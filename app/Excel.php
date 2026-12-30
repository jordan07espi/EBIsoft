<?php
use PhpOffice\PhpSpreadsheet\{Spreadsheet,Reader\Xlsx,Shared\Date,Cell\DataType};
function excel(Dao $db,$type,$download){
    require __DIR__.'/../vendor/autoload.php';
    check(isset(Plan::HEADERS[$type]));
    $headers=Plan::HEADERS[$type];
    if($download){
        $book=new Spreadsheet();
        $sheet=$book->getActiveSheet();
        $sheet->fromArray($headers);
        $sheet->getStyle('A1:F1')->getFont()->setBold(true);
        $sheet->getDefaultColumnDimension()->setWidth(24);
        $sheet->getStyle('A2:F1001')->getNumberFormat()->setFormatCode('@');
        $sheet->freezePane('A2');
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="'.($type==='lesson'?'clases':'turnos').'.xlsx"');
        (new PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save('php://output');
        exit;
    }
    $file=$_FILES['file']['tmp_name']??'';
    check(is_uploaded_file($file) && filesize($file)<=2000000,'Selecciona un XLSX de hasta 2 MB.');
    $zip=new ZipArchive();
    check($zip->open($file)===true && $zip->numFiles<200,'Archivo inválido.');
    $size=0;
    for($i=0;$i<$zip->numFiles;$i++) $size+=$zip->statIndex($i)['size'];
    check($size<8000000,'Libro demasiado grande.');
    $zip->close();
    $reader=new Xlsx();
    $info=$reader->listWorksheetInfo($file);
    check(count($info)===1 && $info[0]['totalRows']<=1001 && $info[0]['totalColumns']<=6,'Usa una hoja y hasta 1000 filas de datos.');
    $sheet=$reader->load($file)->getSheet(0);
    $rows=[];
    for($n=1;$n<=$sheet->getHighestDataRow();$n++){
        $r=[];
        foreach($headers as $i=>$header){
            $cell=$sheet->getCell([$i+1,$n]);
            check($cell->getDataType()!==DataType::TYPE_FORMULA,"Fila $n con fórmula. Pega solo valores.");
            $v=trim((string)$cell->getValue());
            if(!$i && is_numeric($v) && Date::isDateTime($cell)) $v=Date::excelToDateTimeObject($v)->format('Y-m-d');
            $r[]=$v;
        }
        if($n===1) check($r===$headers,'Encabezados incorrectos. Usa la plantilla.');
        elseif(implode('',$r)!=='') $rows[$n]=$r;
    }
    check($rows,'La plantilla está vacía.');
    asort($rows);
    return $db->transaction(function()use($db,$type,$rows){
        $plan=new Plan($db);
        $warnings=$seen=[];
        foreach($rows as $n=>$r){
            try {
                $key=implode('/',array_slice($r,0,$type==='lesson'?1:4));
                check(!isset($seen[$key]),'Registro duplicado.');
                $seen[$key]=true;
                if($msg=$plan->save($type,$r)) $warnings[]=$msg;
            } catch(DomainException|PDOException $e){
                throw new DomainException("Fila $n · ".($e instanceof PDOException?'Conflicto de turnos.':$e->getMessage()));
            }
        }
        return ['message'=>count($rows).' filas guardadas. '.implode("\n",$warnings)];
    });
}

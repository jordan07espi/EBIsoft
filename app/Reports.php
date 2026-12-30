<?php
use PhpOffice\PhpSpreadsheet\{Spreadsheet,Cell\DataType,Cell\Coordinate,Writer\Xlsx,Shared\Date};

final class Reports {
    private const MONTHS=['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
    private const TIMES=[1=>'09:00',2=>'11:00'];
    private array $sundays=[];
    private string $from,$to,$scope;
    private int $service=0,$room=0;

    function __construct(private Dao $db,private string $module,private array $p,private bool $lead,private int $uid){
        check(in_array($module,['Usuarios','Niños','Enseñanzas','Turnos','Bioseguridad','Asistencia','Resumen'],true));
        $this->from=$this->to=$p['day'];
        $this->scope=$p['period']??'day';
        if(in_array($module,['Usuarios','Niños'])){
            $this->scope='directory';
            $this->from=$this->to=churchToday();
            return;
        }
        check(in_array($this->scope,['day','month','year'],true));
        if(!$lead && $module==='Bioseguridad')check($this->scope==='day','Solo se permite el turno de hoy.');
        if($this->scope!=='day'){
            $year=number($p['year']??substr($p['day'],0,4),1900,9999);
            $month=$this->scope==='year'?1:number($p['month']??(int)substr($p['day'],5,2),1,12);
            $this->from=sprintf('%04d-%02d-01',$year,$month);
            $this->to=$this->scope==='year'?"$year-12-31":date('Y-m-t',strtotime($this->from));
        }
        if(!in_array($module,['Resumen','Enseñanzas'])){
            $this->service=$lead?number($p['serviceFilter']??0,0,2):(int)$p['service'];
            if($module==='Asistencia')$this->room=$lead?number($p['roomFilter']??0,0,4):(int)$p['room'];
        }
    }

    private function directory(){
        $users=$this->module==='Usuarios';
        $list=$users?$this->db->userDirectory($this->p):$this->db->directory();
        $groups=$users?['Administrador','Líder','Miembro']:[...array_slice(ROOMS,1),'Fuera de rango'];
        $counts=array_fill_keys($groups,0);
        $rows=[];
        $needle=mb_strtolower(field($this->p['filter']??'',201,false));
        foreach($list as $r){
            if($users){
                $counts[$r['role']]++;
                $rows[]=[$r['cedula'],$r['first_name'],$r['last_name'],$r['role'],$r['phone'],$r['birth'],$r['active']?'Activo':'Inactivo'];
            }else{
                if($needle!=='' && !str_contains(mb_strtolower($r['name']),$needle))continue;
                $group='Fuera de rango';
                foreach(AGES as $i=>[$min,$max])if($r['age']>=$min&&$r['age']<=$max)$group=ROOMS[$i];
                $counts[$group]++;
                $rows[]=[$r['name'],$r['birth'],$r['age'],$group,$r['picture']?'Sí':'Pendiente'];
            }
        }
        $totals=[];
        foreach($counts as $label=>$n)$totals[]=[$label,$n];
        $totals[]=['Total',count($rows)];
        $headers=$users?['Cédula','Nombres','Apellidos','Rol','Teléfono','Nacimiento','Estado']:['Nombre completo','Nacimiento','Edad','Aula actual','Foto registrada'];
        return [$this->module=>[$headers,$rows],'Totales'=>[[$users?'Rol':'Aula','Cantidad'],$totals]];
    }

    private function records(string $kind):array {
        $sql=match($kind){
            'classes'=>'SELECT t.*,COALESCE(u.name,t.devotional) responsible FROM lessons t LEFT JOIN users u ON u.id=t.devotional_id',
            'team'=>'SELECT t.*,u.name,a.name replacement FROM shifts t JOIN users u ON u.id=t.planned LEFT JOIN users a ON a.id=t.actual',
            'money'=>'SELECT t.*,u.name FROM offerings t LEFT JOIN users u ON u.id=t.recorded_by',
            'kids'=>"SELECT t.*,c.name,TIMESTAMPDIFF(YEAR,c.birth,t.day) age,
                IF(t.present=1 AND f.first_visit=CONCAT(t.day,t.service),1,0) fresh
                FROM visits t JOIN children c ON c.id=t.child
                LEFT JOIN (SELECT child,MIN(CONCAT(day,service)) first_visit FROM visits WHERE present=1 GROUP BY child) f ON f.child=t.child"
        };
        $sql.=' WHERE t.day BETWEEN ? AND ?';
        $args=[$this->from,$this->to];
        if($kind!=='classes' && $this->service){
            $sql.=' AND t.service=?';
            $args[]=$this->service;
        }
        if($this->room){
            $sql.=' AND t.room=?';
            $args[]=$this->room;
        }
        if(!$this->lead && $this->module==='Asistencia'){
            $sql.=' AND EXISTS (SELECT 1 FROM shifts x WHERE x.day=t.day AND x.service=t.service AND x.room=t.room
                AND x.absent=0 AND COALESCE(x.actual,x.planned)=?)';
            $args[]=$this->uid;
        }
        $sql.=' ORDER BY t.day'.match($kind){
            'classes'=>'','team'=>',t.service,t.room,t.slot','money'=>',t.service,t.room','kids'=>',t.service,t.room,c.name'
        };
        return $this->db->rows($sql,...$args);
    }

    private function counts($rows){
        $seen=['people'=>[],'children'=>[]];
        $n=array_fill_keys(['Clases','Puestos','Equipo único','Llegadas','Reemplazos','Sin cobertura','Pendientes','Ingresos','Asistencias','09:00','11:00','Niños únicos','Nuevos','Ofrendas USD'],0);
        foreach($rows['classes']??[] as $r)$n['Clases']++;
        foreach($rows['team']??[] as $r){
            $n['Puestos']++;
            $seen['people'][$r['planned']]=true;
            if($r['actual']){
                $n['Llegadas']++;
                if($r['actual']!==$r['planned'])$n['Reemplazos']++;
            }else $n[$r['absent']?'Sin cobertura':'Pendientes']++;
        }
        foreach($rows['kids']??[] as $r){
            $n['Ingresos']++;
            if(!$r['present'])continue;
            $n['Asistencias']++;
            $n[self::TIMES[$r['service']]]++;
            $n['Nuevos']+=(int)$r['fresh'];
            $seen['children'][$r['child']]=true;
        }
        $n['Equipo único']=count($seen['people']);
        $n['Niños únicos']=count($seen['children']);
        foreach($rows['money']??[] as $r)$n['Ofrendas USD']+=(int)round((float)$r['amount']*100);
        $n['Ofrendas USD']/=100;
        $columns=match($this->module){
            'Turnos'=>['Puestos','Equipo único','Llegadas','Reemplazos','Sin cobertura','Pendientes'],
            'Enseñanzas'=>['Clases'],
            'Asistencia'=>['Ingresos','Asistencias','09:00','11:00','Niños únicos','Nuevos'],
            'Bioseguridad'=>array_slice(array_keys($n),1),
            default=>array_keys($n)
        };
        return array_intersect_key($n,array_flip($columns));
    }

    private function sundayDates():Generator {
        $date=(new DateTimeImmutable($this->from))->modify('sunday this week');
        while($date->format('Y-m-d')<=$this->to && (int)$date->format('Y')<=9999){
            yield $date->format('Y-m-d')=>$date;
            $date=$date->modify('+7 days');
        }
    }

    function build(bool $onlyTotals=false):array {
        if($this->scope==='directory')return $this->directory();
        $kinds=match($this->module){
            'Enseñanzas'=>['classes'],'Turnos'=>['classes','team'],'Asistencia'=>['kids'],
            'Bioseguridad'=>['team','kids','money'],default=>['classes','team','kids','money']
        };
        $all=$groups=[];
        foreach($kinds as $kind){
            $all[$kind]=$this->records($kind);
            foreach($all[$kind] as $r){
                $key=$this->scope==='year'?substr($r['day'],0,7):$r['day'];
                $groups[$key][$kind][]=$r;
            }
        }
        $periods=[];
        if($this->scope==='year'){
            foreach(self::MONTHS as $i=>$label)$periods[sprintf('%s-%02d',substr($this->from,0,4),$i+1)]=$label;
        }else{
            foreach($this->sundayDates() as $key=>$date)$periods[$key]=$date->format('d/m/Y');
        }
        $summary=[];
        foreach($periods as $key=>$label)$summary[]=[$label,...array_values($this->counts($groups[$key]??[]))];
        $grand=$this->counts($all);
        $summary[]=['Total',...array_values($grand)];
        $out=['Totales'=>[['Período',...array_keys($grand)],$summary]];
        if($onlyTotals)return $out;
        if($this->module==='Turnos'){
            foreach($this->sundayDates() as $key=>$date)$this->sundays[$key]=[];
            foreach($all['classes'] as $lesson)$this->sundays[$lesson['day']]['devotional']=$lesson['responsible'];
            foreach($all['team'] as $shift)$this->sundays[$shift['day']]['team'][$shift['service']][$shift['room']][]=$shift;
            unset($all['classes']);
        }
        if(isset($all['classes'])){
            $out['Enseñanzas']=[['Fecha','Título','Temática','Tema mensual','Devocional','Notas'],
                array_map(fn($r)=>[$r['day'],$r['title'],$r['topic'],$r['series'],$r['responsible'],$r['notes']],$all['classes'])];
        }
        if(isset($all['team'])){
            $out['Turnos']=[['Fecha','Servicio','Área','Puesto','Asignado','Estado','Quién cubrió','Hora de llegada'],
                array_map(fn($r)=>[$r['day'],self::TIMES[$r['service']],ROOMS[$r['room']],$r['slot'],$r['name'],
                    $r['absent']?'Sin cobertura':(!$r['actual']?'Pendiente':($r['planned']===$r['actual']?'Llegó':'Reemplazo')),
                    $r['replacement'],$r['arrival']?substr($r['arrival'],0,5):''],$all['team'])];
        }
        if(isset($all['kids'])){
            $out['Asistencia']=[['Fecha','Servicio','Aula','Nombre completo','Edad','Presente','Primera visita'],
                array_map(fn($r)=>[$r['day'],self::TIMES[$r['service']],ROOMS[$r['room']],$r['name'],$r['age'],$r['present']?'Sí':'Sin confirmar',$r['fresh']?'Sí':'No'],$all['kids'])];
            $breakdown=[];
            foreach(['kids','money'] as $kind)foreach($all[$kind]??[] as $r){
                $breakdown[$r['day'].' '.$r['service'].' '.$r['room']][$kind][]=$r;
            }
            ksort($breakdown);
            $byRoom=[];
            foreach($breakdown as $key=>$items){
                [$date,$s,$room]=explode(' ',$key);
                $n=$this->counts($items);
                $line=[$date,self::TIMES[$s],ROOMS[$room],$n['Ingresos'],$n['Asistencias'],$n['Nuevos']];
                if(isset($all['money']))$line[]=isset($items['money'])?$n['Ofrendas USD']:null;
                $byRoom[]=$line;
            }
            $out['Por aula']=[['Fecha','Servicio','Aula','Ingresos','Asistencias','Nuevos',...(isset($all['money'])?['Ofrendas USD']:[])],$byRoom];
        }
        if(isset($all['money'])){
            $out['Ofrendas']=[['Fecha','Servicio','Aula','Ofrendas USD','Registrado por'],
                array_map(fn($r)=>[$r['day'],self::TIMES[$r['service']],ROOMS[$r['room']],(float)$r['amount'],$r['name']],$all['money'])];
        }
        return $out;
    }



    private function schedule(Spreadsheet $book):void {
        $sheet=$book->createSheet()->setTitle('Cuadro de turnos');
        $sheet->setShowGridlines(false);
        $sheet->getPageSetup()->setOrientation('landscape')->setPaperSize(9)
            ->setFitToWidth(1)->setFitToHeight(0)->setHorizontalCentered(true);
        $sheet->getPageMargins()->setLeft(.25)->setRight(.25)->setTop(.35)->setBottom(.35);
        $sheet->getColumnDimension('A')->setWidth(15);
        foreach(range('B','F') as $column)$sheet->getColumnDimension($column)->setWidth(29);
        $border=['borderStyle'=>'thin','color'=>['rgb'=>'59667E']];
        $paint=function($range,$fill,$ink,$size=11,$bold=true)use($sheet,$border){
            $sheet->getStyle($range)->applyFromArray([
                'font'=>['name'=>'Calibri','size'=>$size,'bold'=>$bold,'color'=>['rgb'=>$ink]],
                'fill'=>['fillType'=>'solid','startColor'=>['rgb'=>$fill]],
                'alignment'=>['horizontal'=>'center','vertical'=>'center','wrapText'=>true],
                'borders'=>['outline'=>$border],
            ]);
        };
        $colors=[['D5F7E5','095B40'],['DBEEFF','104D91'],['FFE0EF','912057'],['FFFFFF','293659'],['FFF2B7','744909']];
        $row=1;
        foreach($this->sundays as $day=>$details){
            if($row>1)$sheet->setBreak('A'.($row-1),\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet::BREAK_ROW);
            $date=new DateTimeImmutable($day);
            $sheet->mergeCells("A$row:F$row");
            $sheet->setCellValue("A$row",Date::dateTimeToExcel($date));
            $sheet->getStyle("A$row")->getNumberFormat()->setFormatCode('d" DE '.mb_strtoupper(self::MONTHS[(int)$date->format('n')-1]).' DE "yyyy');
            $sheet->getRowDimension($row)->setRowHeight(29);
            $paint("A$row:F$row",'A8CCED','172E50',15);
            $row++;
            $sheet->mergeCells("B$row:C$row")->mergeCells("D$row:F$row");
            $sheet->setCellValue("A$row",500/1440);
            $sheet->getStyle("A$row")->getNumberFormat()->setFormatCode('hh:mm');
            $sheet->setCellValue("B$row",'DEVOCIONAL');
            $person=$details['devotional']??'';
            $sheet->setCellValueExplicit("D$row",$person?:'Por asignar',DataType::TYPE_STRING);
            $sheet->getRowDimension($row)->setRowHeight(max(32,19*ceil(mb_strlen($person)/56)));
            foreach(["A$row","B$row:C$row","D$row:F$row"] as $range)$paint($range,'EAC2D8','49203A',12);
            $row++;
            $sheet->getRowDimension($row)->setRowHeight(41);
            $sheet->setCellValue("A$row",'HORARIO');
            $paint("A$row",'FFE1BF','703C19');
            foreach(ROOMS as $room=>$label){
                $cell=chr(66+$room).$row;
                $sheet->setCellValue($cell,mb_strtoupper($label).($room?"\n".implode(' a ',AGES[$room]).' años':''));
                $paint($cell,...$colors[$room]);
            }
            foreach($this->service?[$this->service]:[1,2] as $index=>$service){
                if($index)$sheet->getRowDimension(++$row)->setRowHeight(7);
                $team=$details['team'][$service]??[];
                $height=max([2,...array_map('count',$team)]);
                $start=++$row;
                $row+=$height-1;
                $sheet->mergeCells("A$start:A$row");
                $sheet->setCellValue("A$start",self::TIMES[$service]."\na\n".($service===1?'10:30':'12:30'));
                $paint("A$start:A$row",'F4F6FB','243363',12);
                $heights=array_fill($start,$height,34);
                foreach(ROOMS as $room=>$_){
                    $col=chr(66+$room);
                    $members=$team[$room]??[null];
                    $count=count($members);
                    foreach($members as $i=>$member){
                        $first=$start+intdiv($height*$i,$count);
                        $last=$start+intdiv($height*($i+1),$count)-1;
                        $range=$col.$first.':'.$col.$last;
                        if($first!==$last)$sheet->mergeCells($range);
                        $name=$member['name']??'';
                        $sheet->setCellValueExplicit($col.$first,$name,DataType::TYPE_STRING);
                        $paint($range,'FFFFFF','1C304D',11,$room>0 && ($member['slot']??0)==1);
                        $size=ceil((8+16*ceil(mb_strlen($name)/20))/($last-$first+1));
                        for($r=$first;$r<=$last;$r++)$heights[$r]=max($heights[$r],$size);
                    }
                }
                foreach($heights as $r=>$h)$sheet->getRowDimension($r)->setRowHeight($h);
            }
            $sheet->getRowDimension(++$row)->setRowHeight(15);
            $row++;
        }
        $sheet->getPageSetup()->setPrintArea('A1:F'.($row-2));
    }
    function download(array $sheets):never {
        require_once __DIR__.'/../vendor/autoload.php';
        $book=new Spreadsheet();
        $caption=$this->from.($this->from!==$this->to?' al '.$this->to:'');
        if($this->service)$caption.=' · '.self::TIMES[$this->service];
        if($this->room)$caption.=' · '.ROOMS[$this->room];
        $book->removeSheetByIndex(0);
        if($this->sundays)$this->schedule($book);
        foreach($sheets as $name=>[$headers,$rows]){
            $sheet=$book->createSheet()->setTitle($name);
            $last=Coordinate::stringFromColumnIndex(count($headers));
            $end=count($rows)+3;
            $sheet->mergeCells("A1:{$last}1")->mergeCells("A2:{$last}2");
            $sheet->setCellValue('A1',"EBIsoft · $name")->setCellValue('A2',$caption);
            $sheet->getRowDimension(1)->setRowHeight(24);
            $sheet->fromArray($headers,null,'A3');
            foreach([1=>'143552',2=>'205373',3=>'087B73'] as $i=>$color){
                $style=$sheet->getStyle("A$i:$last$i");
                $style->getFill()->setFillType('solid')->getStartColor()->setRGB($color);
                $style->getFont()->setBold(true)->setSize($i===1?14:11)->getColor()->setRGB('FFFFFF');
            }
            foreach($headers as $i=>$h){
                $col=Coordinate::stringFromColumnIndex($i+1);
                $width=match($h){
                    'Nombre completo','Asignado','Quién cubrió','Registrado por','Devocional','Título','Temática','Tema mensual','Notas'=>42,
                    'Apellidos','Nombres','Rol','Aula actual','Período'=>24,default=>19
                };
                $sheet->getColumnDimension($col)->setWidth($width);
                $date=in_array($h,['Fecha','Nacimiento']);
                if($end>3 && ($date||$h==='Ofrendas USD'))
                    $sheet->getStyle("{$col}4:$col$end")->getNumberFormat()->setFormatCode($date?'dd/mm/yyyy':'"$" #,##0.00');
                foreach($rows as $j=>$row){
                    $v=$row[$i];
                    if($v===null||$v==='')continue;
                    if($date)$v=Date::dateTimeToExcel(new DateTimeImmutable($v));
                    $sheet->setCellValueExplicit($col.($j+4),$v,is_string($v)?DataType::TYPE_STRING:DataType::TYPE_NUMERIC);
                }
            }
            if($name==='Totales'){
                $style=$sheet->getStyle("A$end:$last$end");
                $style->getFont()->setBold(true);
                $style->getFill()->setFillType('solid')->getStartColor()->setRGB('C6F2E4');
            }elseif($rows)$sheet->setAutoFilter("A3:$last$end");
            if($rows)$sheet->getStyle("A4:$last$end")->getAlignment()->setWrapText(true);
            $sheet->freezePane('B4');
        }
        $book->setActiveSheetIndex(0);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="EBIsoft-'.$this->from.'.xlsx"');
        header('Cache-Control: private, no-store');
        (new Xlsx($book))->save('php://output');
        exit;
    }
}
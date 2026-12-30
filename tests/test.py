"""Solo para la instancia desechable de compose.test.yaml."""
import json, urllib.request as net, urllib.parse, urllib.error, http.cookiejar, io
from openpyxl import load_workbook

def session():
    client=net.build_opener(net.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    token=''
    def send(action,fail=False,file=None,photo=None,**data):
        nonlocal token
        fields=dict(day='2026-12-20',service='1',room='1',token=token)
        fields.update(data)
        headers={}
        if file or photo:
            body=b''
            for key,value in fields.items():
                body+=f'--ebi\r\nContent-Disposition: form-data; name="{key}"\r\n\r\n{value}\r\n'.encode()
            body+=b'--ebi\r\nContent-Disposition: form-data; name="file"; filename="test.xlsx"\r\n\r\n'+(photo or file)+b'\r\n--ebi--\r\n'
            if photo: body=body.replace(b'name="file"; filename="test.xlsx"',b'name="photo"; filename="test.png"')
            headers['Content-Type']='multipart/form-data; boundary=ebi'
        else:
            body=urllib.parse.urlencode(fields).encode()
        try:
            with client.open(net.Request('http://127.0.0.1:8098/api.php?a='+action,body,headers)) as r:
                raw=r.read()
        except urllib.error.HTTPError as e:
            msg=e.read().decode()
            if fail and 'error' in msg: return msg
            raise AssertionError((action,msg))
        assert not fail,action
        if action=='template': return load_workbook(io.BytesIO(raw))
        result=json.loads(raw)
        token=result['token']
        return result
    send('init')
    return send

def book(kind,rows):
    wb=admin('template',type=kind)
    for i,row in enumerate(rows,2):
        for j,x in enumerate(row,1): wb.active.cell(i,j,x)
    out=io.BytesIO()
    wb.save(out)
    return out.getvalue()

admin=session()

admin('login',code='test-local',cedula='0000000001',first_name='Admin',last_name='Prueba')
for i in range(2,102):
    admin('user',cedula=f'{i:010}',first_name='Persona',last_name=str(i),role='Líder' if i==5 else 'Miembro')
bio=session()
teacher=session()
leader=session()
for i,c in [(2,bio),(3,teacher),(5,leader)]: c('login',cedula=f'{i:010}',password=f'{i:010}')
teacher('lesson',fail=True)
member=dict(first_name='María',last_name='Prueba',cedula='0900000000',role='Miembro')
for role in ('Líder','Administrador'):
    leader('user',fail=True,**{**member,'role':role})
teacher('user',fail=True,**member)
for target in (1,5):
    leader('reset',id=target,fail=True)
    leader('user',id=target,active=0,fail=True,**member)
leader('user',**member)
new=next(x for x in leader('state',page='Usuarios')['users'] if x['cedula']==member['cedula'])
account=session()
account('login',cedula=new['cedula'],password=new['cedula'])
account('password',current=new['cedula'],password='otraClave')
leader('reset',id=new['id'])
account('state',fail=True)
account('login',cedula=new['cedula'],password=new['cedula'])
leader('user',id=new['id'],active=0,**member)
account('state',fail=True)
account('login',cedula=new['cedula'],password=new['cedula'],fail=True)
leader('user',id=new['id'],active=1,**member)
account('login',cedula=new['cedula'],password=new['cedula'])
import base64
photo=base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')
leader('child',name='SIN FOTO',birth='2024-01-01',fail=True)
leader('child',name='IMAGEN INVÁLIDA',birth='2024-01-01',photo=b'invalid',fail=True)
leader('child',name='Prueba Directorio',birth='2018-01-01',photo=photo)
directory=admin('state',page='Niños')['directory']
assert directory[0]['picture'] and directory[0]['age']==int(admin('init')['today'][:4])-2018
assert teacher('state',page='Niños')['directory']
assert teacher('childPhoto',id=directory[0]['id'])['image']
teacher('child',id=directory[0]['id'],name='Cambio',birth='2018-01-01',fail=True)
assert leader('childPhoto',id=directory[0]['id'])['image']
leader('child',id=directory[0]['id'],name='Actualizado',birth='2018-01-02')
assert admin('state',page='Niños')['directory'][0]['name']=='ACTUALIZADO'
leader('lesson',titulo='Clase')
leader('lesson',titulo='Clase corregida')
assert leader('state')['lessons'][0]['title']=='CLASE CORREGIDA'
leader('import',type='lesson',file=book('lesson',[['2026-12-27','Navidad']]))
# El turno 2 de Bioseguridad debe ser independiente del aula 2.
leader('shift',day='2026-11-01',servicio=1,aula=1,puesto=1,cedula='0000000003')
leader('shift',day='2026-11-01',servicio=1,aula=0,puesto=1,cedula='0000000001')
assert leader('state',day='2026-11-01')['team'][0]['id']==2
rows=[['2026-12-20',1,0,1,'0000000002'],['2026-12-20',1,1,1,'0000000003']]
leader('import',type='shift',file=book('shift',rows+[['2026-12-27',1,1,1,'9999999999']]),fail=True)
assert not bio('state')['team']
leader('import',type='shift',file=book('shift',rows))
assert 'repite' in leader('shift',day='2026-12-27',servicio=2,aula=1,puesto=1,cedula='0000000003')['message']
assert not bio('state')['bio']
bio('money',amount='3',fail=True)
bio('search',q='Pe',fail=True)
tid=leader('state')['team'][1]['id']
leader('arrival',id=tid,status='normal',arrival='08:52')
leader('entry',name='Prueba',birth='2023-02-01',on=1,fail=True)
leader('entry',name='Prueba',birth='2023-02-01',on=1,photo=photo)
kid=teacher('state')['kids'][0]
assert kid['present']==0
teacher('present',room=2,id=kid['id'],on=1,fail=True)
teacher('present',id=kid['id'],on=1)
teacher('money',amount='1',fail=True)
leader('money',amount='1,50')
assert leader('state')['money'][0]['amount']=='1.50'
admin('present',service=2,id=kid['id'],on=1)
st=admin('state')
assert st['unique']==1 and sum(int(r['fresh']) for r in st['summary'])==1
leader('arrival',id=tid,status='cover',actual=4,arrival='09:02')
assert not teacher('state')['kids']
leader('arrival',id=tid,status='absent')
assert leader('state')['team'][1]['absent']
print('OK: acceso, permisos, Excel, rotación, ingresos, ofrendas, asistencia, cobertura y ausencias')

for who in (1,2,5):
    leader('lesson',day='2026-12-13',titulo='Lección ñ',tematica='Jesús',serie='Fe',notas='Oración',devocional=who)
    l=leader('state')['lessons'][0]
    assert l['devotional_id']==who and l['title']=='LECCIÓN Ñ' and l['notes']=='ORACIÓN'
leader('lesson',day='2026-12-13',titulo='Inválido',devocional='sin usuario',fail=True)
assert 'repite Devocional' in leader('lesson',titulo='Clase corregida',devocional=5)['message']
suggestions=leader('search',day='2026-12-27',q='')['matches']
assert len(suggestions)==6 and not {2,3,5}.intersection(u['id'] for u in suggestions)
assert leader('search',day='2026-12-27',q='0000000002')['matches'][0]['id']==2
assert 'repite Bioseguridad' in leader('shift',day='2026-12-27',servicio=2,aula=0,puesto=1,cedula='0000000002')['message']
leader('import',type='lesson',file=book('lesson',[['2027-01-03','gracia','fe','serie','0000000001','notas']]))
saved=leader('state',day='2027-01-03')['lessons'][0]
assert saved['devotional_id']==1 and saved['series']=='SERIE'
print('OK sugerencias, alertas y devocional por rol y Excel')

today=bio('init')['today']
assert today=='2026-12-27'
assert bio('state',day=today)['bioServices']==[2]
assert not bio('state',day=today)['bio']
bio('money',day=today,amount='1',fail=True)
current=bio('state',day=today,service=2)
assert current['bio'] and not current['calendar']
bio('money',day=today,service=2,amount='1')
assert not teacher('state',day=today,service=2)['money']
post=current['team'][0]['id']
leader('arrival',day=today,service=2,id=post,status='cover',actual=4,arrival='10:30')
assert not bio('state',day=today,service=2)['bioServices']
replacement=session()
replacement('login',cedula='0000000004',password='0000000004')
assert replacement('state',day=today,service=2)['bio']
leader('arrival',day=today,service=2,id=post,status='pending')
assert not replacement('state',day=today,service=2)['bio']
assert admin('state',day='2027-01-03')['bio'] and leader('state')['bio']
print('OK permisos por domingo, servicio y reemplazo')

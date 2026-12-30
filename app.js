
const $=s=>document.querySelector(s), app=$('#app'), modal=$('dialog')
let config,me,lead,day,service=1,room=1,page='Inicio',data,token,lesson,timer,busy=false
const esc=v=>String(v??'').replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;').replaceAll('"','&quot;')
const logo='<div class="brand flex items-center gap-2"><span class="brand-mark"><img width="600" height="600" src="icon192.png" alt=""></span><span>EBI<b>soft</b></span></div>'
let clockOffset=0,manualDay=''
const churchTime=()=>new Intl.DateTimeFormat('en-GB',{timeZone:'America/Guayaquil',hour:'2-digit',minute:'2-digit',hourCycle:'h23'}).format(Date.now()+clockOffset)
const suggestedService=()=>!lead&&data?.bioServices.length===1?data.bioServices[0]:(churchTime()<'10:45'?1:2)
const autoBio=()=>page==='Bioseguridad' && day===config.today && manualDay!==day
function checkService(){
    if(!busy&&!modal.open&&!calendar.open&&autoBio()&&service!==suggestedService()){
        guard(async()=>{await refresh();toast('Horario actualizado · '+services[service])})
    }
}
setInterval(checkService,15000)
document.addEventListener('visibilitychange',()=>{if(!document.hidden)checkService()})
const services=['','09:00 – 10:30','11:00 – 12:30']
const roomName=n=>config.rooms[n]+(+n?' · '+config.ages[n].join('–')+' años':'')
const iso=d=>d.toISOString().slice(0,10)
const shiftDate=(v,n)=>iso(new Date(+new Date(v+'T12:00Z')+n*86400000))
const fmt=v=>new Date(v+'T12:00').toLocaleDateString('es-EC',{day:'numeric',month:'long',year:'numeric'})
const cash=v=>'$ '+Number(v).toFixed(2).replace('.',',')
const btn=(text,action,arg='',style='soft')=>`<button type="button" class="${style}" data-action="${action}" data-arg="${esc(arg)}">${text}</button>`
const input=(label,name,value='',type='text',attr='required')=>`<label>${label}<input name="${name}" type="${type}" value="${esc(value)}" ${attr}></label>`
const options=(items,current)=>items.map(([k,v])=>`<option value="${esc(k)}" ${k==current?'selected':''}>${esc(v)}</option>`).join('')
const select=(label,name,items,v)=>`<label>${label}<select name="${name}" required>${options(items,v)}</select></label>`
const empty=t=>`<p class="empty">${t}</p>`
const row=(a,b)=>`<div class="line flex items-center justify-between flex-wrap gap-2"><div>${a}</div><div class="flex items-center flex-wrap gap-2">${b}</div></div>`
const header=(a,b='')=>`<div class="flex items-center justify-between flex-wrap gap-2 section"><h2>${a}</h2><div class="flex items-center flex-wrap gap-2">${b}</div></div>`
const icon=i=>`<svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="${[
'M3 10L12 3l9 7v11h-6v-7H9v7H3Z','M12 6Q8 3 2 5v14q5-2 10 1q5-3 10-1V5q-6-2-10 1v14','M4 5h16v16H4zM8 3v4m8-4v4M4 10h16m-12 4h1m5 0h1m-7 3h1','M12 2l9 4q0 12-9 16Q3 18 3 6ZM8 12l3 3 5-6','M9 4H5v17h14V4h-4M9 3h6v4H9zm-1 11 3 3 5-6','M3 21h18M6 17v-5m6 5V4m6 13V8','M3 21v-2a6 6 0 0 1 12 0v2M9 11a4 4 0 1 1 0-8 4 4 0 1 1 0 8m7-7a4 4 0 0 1 0 7m1 3q5 1 4 7','M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20M8 10h.1m7.9 0h.1M8 14q4 5 8 0M12 2q-4 4 1 4'
][i]}"/></svg>`
function toast(msg){
    const box=modal.open?$('#error'):$('#toast')
    box.textContent=msg
    box.hidden=false
    clearTimeout(timer)
    timer=setTimeout(()=>box.hidden=true,6500)
}
async function api(action,values={},signal){
    const form=values instanceof FormData?values:new FormData()
    if(form!==values) for(const [k,v] of Object.entries(values)) form.set(k,v)
    for(const [k,v] of Object.entries({day,service,room,token,page})) if(!form.has(k)) form.set(k,v)
    const res=await fetch('api.php?a='+action,{method:'POST',body:form,signal})
    if(res.ok && ['template','export'].includes(action)) return res.blob()
    const obj=await res.json()
    if(obj.error) throw Error(obj.error)
    if(obj.serverTime)clockOffset=obj.serverTime*1000-Date.now()
    token=obj.token
    return obj
}
async function guard(fn){
    if(busy)return
    busy=true
    try{await fn()}catch(e){toast(e.message==='Failed to fetch'?'Sin conexión. Vuelve a intentarlo.':e.message)}
    finally{busy=false}
}
async function start(){
    config=await api('init')
    me=config.me
    if(!me){
        const first=config.setup
        app.innerHTML=`<div class="login"><section><div class="intro">${logo}<h1>Escuela Bíblica<br>Infantil</h1><p>Iglesia Rey de Vida</p></div></section>
        <article><form data-do="login"><small>EBI · REY DE VIDA</small><h1>${first?'Crea tu cuenta':'¡Bienvenido!'}</h1>
        <p>${first?'Configura el primer administrador de EBIsoft.':'Ingresa para consultar tu servicio y tus clases.'}</p>
        ${first?input('Código de instalación','code','','password','required autocomplete="off"')+profile({}):''}
        ${input('Cédula','cedula','','text','required inputmode="numeric" pattern="[0-9]{10}" maxlength="10" placeholder="10 dígitos" autocomplete="username"')}
        ${first?'<p>Tu contraseña inicial será tu cédula.</p>':input('Contraseña','password','','password',`required minlength="8" placeholder="Mínimo 8 caracteres" autocomplete="${first?'new':'current'}-password"`)}
        <button>${first?'Crear administrador':'Iniciar sesión'} &nbsp; →</button></form></article></div>`
        decorateDates(app)
        return
    }
    lead=me.role!=='Miembro'
    day=shiftDate(config.today,(7-new Date(config.today+'T12:00Z').getUTCDay())%7)
    await refresh()
    connect()
    checkPush()
    birthdayWelcome()
}
async function refresh(){
    if(!lead&&page==='Bioseguridad')day=config.today
    if(data && data.selectedDay!==day)manualDay=''
    if(autoBio())service=suggestedService()
    const requestedFilter=userRequest
    try{
        data=await api('state',page==='Usuarios'?{filter,filterRole}:{})
        if(!lead&&page==='Bioseguridad'&&!data.bio){
            if(!data.bioServices.length){
                page='Inicio'
                manualDay=''
                toast('Bioseguridad no está asignada a tu cuenta para hoy.')
            }else{
                service=data.bioServices[0]
                manualDay=''
                data=await api('state')
                if(!data.bio)page='Inicio'
            }
        }
        if(page==='Asistencia' && !data.teacher && data.mine.some(Boolean)){
            room=data.mine.find(Boolean)
            data=await api('state')
        }
    }catch(error){
        app.innerHTML='<main><h1>No se pudo actualizar la jornada</h1><p>Comprueba la conexión o vuelve a iniciar sesión.</p>'+btn('Reintentar','retry')+'</main>'
        throw error
    }
    data.selectedDay=day
    lesson=data.lessons.find(x=>x.day===day)||{}
    const search=$('#search'),focused=document.activeElement===search
    const userFocus=document.activeElement?.id==='userFilter'
    render()
    if(page==='Usuarios'&&requestedFilter!==userRequest)filterUsers()
    if(userFocus&&$('#userFilter'))$('#userFilter').focus({preventScroll:true})
    if(page==='Resumen')loadTotals()
    if(search && $('#search')){
        $('#search').value=search.value
        $('#search').dispatchEvent(new Event('input',{bubbles:true}))
        if(focused)$('#search').focus({preventScroll:true})
    }
    photos()
}

const compact=matchMedia('(max-width: 1000px)')
let menuOpen=!compact.matches&&localStorage.getItem('ebi-nav')!=='closed'
function toggleMenu(open){
    menuOpen=open
    if(!compact.matches)localStorage.setItem('ebi-nav',open?'open':'closed')
    if(!$('#sidebar'))return
    $('#sidebar').hidden=!open
    $('#curtain').hidden=!open||!compact.matches
    $('#hamburger').hidden=open
    $('#hamburger').setAttribute('aria-expanded',String(open))
    $('main').inert=open&&compact.matches
    if(open)$('#closeNav').focus()
    else $('#hamburger').focus({preventScroll:true})
}
compact.onchange=()=>toggleMenu(!compact.matches&&localStorage.getItem('ebi-nav')!=='closed')
document.addEventListener('keydown',e=>{
    if(e.key==='Escape'&&menuOpen&&compact.matches&&!modal.open)toggleMenu(false)
})
function myProfile(){
    return `<article class="identity">${avatar(me)}<small>${me.role}</small><h2>${esc(me.name)}</h2><p>Cédula · ${esc(me.cedula)}</p></article>
    <div class="settings"><article>${header('Datos personales',btn('Editar perfil','editProfile'))}
    ${row('Teléfono',esc(me.phone)||'Sin registrar')}${row('Nacimiento',me.birth?fmt(me.birth):'Sin registrar')}
    <p>En tu cumpleaños el equipo recibe un aviso con tu nombre, sin tu edad ni año de nacimiento.</p></article>
    <article>${header('Cuenta y avisos')}
    ${row('Contraseña',btn('Cambiar clave','password'))}
    <div id="device">${deviceButtons()}</div>
    ${btn('Cerrar sesión','logout')}</article></div>`
}
function celebrations(){
    return data.birthdays.map(u=>`<article class="celebrate"><small>Cumpleaños de hoy</small><h3>${u.id===me.id?'¡Feliz cumpleaños, '+esc(u.name)+'! Que Dios bendiga tu vida.':'¡Hoy cumple años '+esc(u.name)+'!'}</h3></article>`).join('')
}
function render(){
    const pages={Inicio:home}
    if(lead)Object.assign(pages,{Enseñanzas:lessons,Turnos:shifts})
    if(lead||data.bioServices.length)pages.Bioseguridad=bio
    pages.Asistencia=attendance
    if(lead)Object.assign(pages,{Resumen:summary,Usuarios:users})
    pages.Niños=childDirectory
    pages.Perfil=myProfile
    const icons={Inicio:0,Enseñanzas:1,Turnos:2,Bioseguridad:3,Asistencia:4,Resumen:5,Usuarios:6,Niños:7,Perfil:6}
    if(!Object.hasOwn(pages,page))page='Inicio'
    const memberBio=!lead&&page==='Bioseguridad'
    app.innerHTML=`<aside id="sidebar" ${menuOpen?'':'hidden'}>
    <div class="flex items-center justify-between">${logo}<button type="button" id="closeNav" data-action="menu" aria-label="Cerrar menú" title="Ocultar menú"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5v14M20 12H9m5-5-5 5 5 5"/></svg></button></div>
    <nav>${Object.keys(pages).map(p=>btn(icon(icons[p])+p,'page',p,p===page?'active':'')).join('')}</nav>
    <footer><strong>${esc(me.name)}</strong><p>${me.role}</p>${btn('Salir','logout')}</footer></aside>
    <div id="curtain" data-action="menu" ${menuOpen&&compact.matches?'':'hidden'}></div>
    <main ${menuOpen&&compact.matches?'inert':''}><header class="flex items-center gap-2 top" aria-label="Barra de navegación">
    <button id="hamburger" ${menuOpen?'hidden':''} class="soft" data-action="menu" aria-label="Menú" aria-controls="sidebar" aria-expanded="${menuOpen}"><svg width="22" height="22" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 5h18M3 12h18M3 19h18"/></svg></button>
    <h1>${page}</h1>
    ${['Inicio','Perfil'].includes(page)?'':btn('<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3v12m-5-5 5 5 5-5M4 15v5h16v-5"/></svg>Excel','report','','export')}
    <button class="profile-link" aria-label="Mi perfil" data-action="page" data-arg="Perfil">${me.picture?avatar(me):esc(me.name[0])}</button></header>
    ${['Usuarios','Niños','Perfil'].includes(page)?'':`<div class="toolbar flex justify-between items-center flex-wrap gap-2">
    ${memberBio?`<strong>Domingo, ${fmt(day)}</strong>`:`<div class="date flex items-center">${btn('‹','week',-7)}<button class="day-trigger flex items-center gap-2" data-calendar="day">${icon(2)} Domingo, ${fmt(day)}</button><input tabindex="-1" aria-label="Domingo" type="date" id="day" value="${day}" min="1900-01-07" step="7">${btn('›','week',7)}</div>`}
    ${page==='Enseñanzas'?'<span class="shared">Una enseñanza para ambos servicios</span>':`<div class="tabs">${(memberBio?data.bioServices:[1,2]).map(s=>btn(services[s],'service',s,service===s?'selected':'')).join('')}</div>`}</div>`}
    ${pages[page]()}</main>`
}
function hero(){
    return `<section class="hero"><small>${esc(lesson.series||'Enseñanza del domingo')}</small>
    <h2>${esc(lesson.title||'Clase por planificar')}</h2><p>${esc(lesson.topic)}</p>
    ${lesson.devotional?`<p>Devocional · 08:20 · ${esc(lesson.devotional)}</p>`:''}
    ${lesson.notes?`<p>${esc(lesson.notes)}</p>`:''}
    ${lead?btn(lesson.title?'Editar clase':'+ Planificar clase','lesson'):''}</section>`
}
const count=(s,key='total',r=0)=>data.summary.filter(x=>(!s||x.service===s)&&(!r||x.room===r)).reduce((a,x)=>a+Number(x[key]),0)
const stats=()=>`<div class="stats grid">${[['Niños únicos',data.unique],['Primera visita',count(0,'fresh')],['09:00 · Presentes',count(1)],['11:00 · Presentes',count(2)]].map(([k,v],i)=>`<article><span>${k}</span><b>${v}</b></article>`).join('')}</div>`
function home(){
    return celebrations()+hero()+stats()+header('Mi servicio',lead?btn('Ver turnos →','page','Turnos'):'')+
    `<article>${data.mine.map(r=>row(`<strong class="area area${r}">${roomName(r)}</strong>`,r||data.bio?btn(r?'Tomar lista':'Control de ingreso','page',r?'Asistencia':'Bioseguridad','primary'):'Disponible solo el domingo asignado')).join('')||empty('No tienes un puesto asignado en este servicio.')}</article>`+
    (lead?header('Equipo del domingo')+teamGrid(false):'')
}
function lessons(){
    return hero()+header('Plan anual · '+day.slice(0,4),lead?btn('Importar Excel','excel','lesson')+btn('+ Clase','lesson','new','primary'):'')+
    `<article>${data.lessons.map(l=>row(`<small>${fmt(l.day)}</small><h3>${esc(l.title)}</h3><p>${esc(l.topic)}</p>`,btn('Ver domingo','date',l.day))).join('')||empty('Aún no hay clases registradas este año.')}</article>`
}

function teamPerson(t){
    const initials=t.name.trim().split(/\s+/).slice(0,2).map(v=>v[0]).join('')
    const repeat=data.previous.some(x=>x.room===t.room&&x.person===t.planned)
    return `<span class="shift-person"><span class="portrait-sm">${esc(initials)}${avatar(t,t.planned)}</span>
        <span><b>${esc(t.name)}</b><span class="shift-meta">${t.slot===1&&t.room?'Responsable · ':''}Puesto ${t.slot}</span>
        ${repeat?'<span class="warn">Repite del domingo anterior</span>':''}</span></span>`
}
function teamGrid(edit){
    return `<div class="team grid">${config.rooms.map((_,r)=>{
        const members=data.team.filter(t=>t.room===r)
        return `<article class="area area${r}">
        <div class="shift-head"><h3>${roomName(r)}</h3><span>${members.length}</span></div>
        <div class="shift-list">${members.map(teamPerson).join('')||empty('Sin asignar')}</div>
        ${edit&&lead?`<div class="shift-actions">${btn('+ Asignar','add',r)}${members.length?btn('Editar','editArea',r):''}</div>`:''}</article>`
    }).join('')}</div>`
}

function addTeam(area){
    const slots=Array.from({length:20},(_,i)=>i+1).filter(n=>!data.team.some(t=>t.room===area&&t.slot===n))
    if(!slots.length)return toast('Ya se asignaron los 20 puestos.')
    dialog('Asignar equipo','shift',`<p>${fmt(day)} · ${services[service]}<br>${badge(area)}</p>`+
        hidden('aula',area)+hidden('members','')+
        picker('batch','','',0,0,area)+
        `<section class="selected-team"><h3 id="selectionCount" aria-live="polite"></h3><div id="selectedMembers"></div></section>`,'Guardar equipo')
    const el=$('#lookup'),chosen=[],submit=el.form.lastElementChild
    el.required=false
    el.onkeydown=e=>{
        if(e.key==='Enter'){
            e.preventDefault()
            $('#matches button:not(:disabled)')?.click()
        }
    }
    const draw=()=>{
        el.form.elements.members.value=JSON.stringify(chosen.map((u,i)=>({id:u.id,slot:slots[i]})))
        submit.disabled=!chosen.length
        $('#selectionCount').textContent=`Seleccionados (${chosen.length})`
        $('#selectedMembers').innerHTML=chosen.map((u,i)=>`<div>${teamPerson({...u,room:area,slot:slots[i],planned:u.id})}
            <button type="button" class="soft" aria-label="Quitar a ${esc(u.name)}">Quitar</button></div>`).join('')||
            empty('Selecciona varios integrantes y guarda el equipo una sola vez.')
        $('#selectedMembers').querySelectorAll('button').forEach((b,i)=>b.onclick=()=>{
            chosen.splice(i,1)
            draw()
            el.focus()
        })
        photos($('#selectedMembers'))
        for(const b of el.form.querySelectorAll('#matches button'))el.markOption(b)
    }
    el.markOption=b=>{
        const id=Number(b.dataset.id)
        const assigned=data.team.find(t=>t.planned===id||t.actual===id)
        const note=chosen.some(u=>u.id===id)?'✓ Seleccionado':assigned?'Asignado en '+config.rooms[assigned.room]:chosen.length===slots.length?'Sin puestos libres':''
        b.disabled=!!note
        b.querySelector('.option-state').textContent=note
    }
    el.addPerson=u=>{
        chosen.push(u)
        draw()
        el.focus()
        el.select()
    }
    draw()
}

function editArea(r){
    const members=data.team.filter(t=>t.room===r)
    if(members.length===1)return act('shift',members[0].id)
    dialog('Editar · '+roomName(r),'',`<p>Selecciona el puesto que quieres cambiar o quitar.</p>
        <div class="edit-area area${r}">${members.map(t=>btn(teamPerson(t)+'<span aria-hidden="true">›</span>','shift',t.id)).join('')}</div>`)
    photos(modal)
}
function shifts(){
    const days=[...new Set(data.calendar.filter(x=>x.day.startsWith(day.slice(0,7))).map(x=>x.day))]
    return header('Distribución del equipo',lead?btn('Importar Excel','excel','shift'):'')+teamGrid(true)+header('Turnos del mes')+
    `<article>${days.map(d=>row(fmt(d),data.calendar.filter(x=>x.day===d).map(x=>btn((x.service===1?'09:00':'11:00')+' · '+x.n+(+x.mine?' · Mi turno':''),'goto',d+','+x.service)).join(''))).join('')||empty('Todavía no hay turnos este mes.')}</article>`
}
function tabs(){
    return `<div class="rooms flex gap-2 flex-wrap">${config.rooms.slice(1).map((x,i)=>btn(roomName(i+1),'room',i+1,'area area'+(i+1)+(room===i+1?' chosen':''))).join('')}</div>`
}
function roster(entry){
    const kids=data.kids.slice().sort((a,b)=>(a.present===null)-(b.present===null))
    return header(entry?'Ingreso de niños':'Lista del aula',btn('+ Nuevo niño','child',entry?'entry':'present','primary'))+
    `<article><p>${kids.filter(k=>k.present!==null).length} ingresos · ${kids.filter(k=>k.present).length} presentes</p>
    <input id="search" type="search" placeholder="Buscar por nombre" aria-label="Buscar niño"><div id="kids">
    ${kids.map(k=>{
        const checked=entry?k.present!==null:k.present
        return row(`<b>${esc(k.name)}</b><p>${k.age} años ${k.present===null?'':' · Ingresó'} ${k.first_day===day?' · Primera visita':''}</p>`,
            btn(checked?(entry?'✓ Ingresó':'✓ Presente'):(entry?'Registrar ingreso':'Marcar presente'),entry?'entry':'present',k.id+','+(checked?0:1),checked?'done':'soft'))
    }).join('')||empty('No hay niños registrados en esta aula.')}</div></article>`
}
function attendance(){
    return tabs()+(data.teacher?roster(false):empty('Selecciona el servicio y el aula que tienes asignados.'))
}
const amount=(s,r)=>data.money.find(m=>m.service===s&&m.room===r)?.amount
function bio(){
    const today=day===config.today
    const status=!lead&&data.bioServices.length===1?'Servicio asignado':!today?'Consulta por fecha':autoBio()?'Horario automático':'Horario manual'
    return `<div class="bio-time flex items-center justify-between flex-wrap gap-2">
        <div><small>${status} · ${services[service]}</small><b>${esc(lesson.title||'Clase por planificar')}</b></div>
        ${today&&!autoBio()&&(lead||data.bioServices.length>1)?btn('Usar horario automático','auto'):''}</div>`+bioControls()
}
function bioControls(){
    if(!data.bio)return empty('El control está disponible para el equipo de Bioseguridad asignado al servicio.')
    return header('<span class="area area0">Bioseguridad</span> · Llegada del equipo')+`<article>${data.team.map(t=>row(`<b>${esc(t.name)}</b><p><span class="area area${t.room}">${config.rooms[t.room]}</span> · Puesto ${t.slot}</p>`,
    (t.absent?'Sin cobertura':t.actual?esc(t.actual!==t.planned?t.replacement+' · ':'')+t.arrival.slice(0,5):'')+btn(t.absent||t.actual?'Editar':'Registrar','arrival',t.id))).join('')||empty('No hay puestos planificados.')}</article>`+
    header('Control por aula')+tabs()+`<article>${row('Ofrenda · '+badge(room),btn(amount(service,room)==null?'Registrar ofrenda':cash(amount(service,room))+' · Editar','money'))}</article>`+roster(true)
}
function summary(){
    const sum=s=>cash(data.money.filter(m=>!s||m.service===s).reduce((a,m)=>a+Math.round(m.amount*100),0)/100)
    return stats()+periodPanel()+header('Asistencia por aula')+`<article>${config.rooms.slice(1).map((x,i)=>row(badge(i+1),`09:00 · ${count(1,'total',i+1)} &nbsp; 11:00 · ${count(2,'total',i+1)} &nbsp; Nuevos · ${count(0,'fresh',i+1)}`)).join('')}
    ${row('<b>Asistencias de ambos servicios</b>',count(0))}<p>Un niño que asiste a los dos servicios cuenta una vez en niños únicos y dos en asistencias.</p></article>`+
    (data.bio?header(lead?'Ofrendas del domingo':'Ofrendas del servicio')+`<article>${[1,2].filter(s=>lead||s===service).map(s=>`<h3>${services[s]}</h3>`+config.rooms.slice(1).map((x,i)=>row(badge(i+1),amount(s,i+1)==null?'Sin registrar':cash(amount(s,i+1)))).join('')+row('<b>Subtotal</b>',sum(s))).join('')}${row('<b>Total registrado</b>',sum(0))}</article>`:'')
}

function childFields(k={}){
    return input('Nombres y apellidos completos','name',k.name,'text','required maxlength="100"')+
        input('Fecha de nacimiento','birth',k.birth,'date',`required max="${config.today}"`)+
        input(k.picture?'Reemplazar foto (opcional)':'Foto del niño','photo','','file',`accept="image/jpeg,image/png,image/webp" ${k.picture?'':'required'}`)+
        '<img class="photo-preview" hidden alt="Vista previa">'
}
function childDirectory(){
    return header(`Fichas · ${data.directory.length}`,btn('+ Nuevo niño','record','','primary'))+
        `<input id="search" type="search" placeholder="Buscar por nombre o apellido" aria-label="Buscar niño">
        <div class="directory grid" id="kids">${data.directory.map(k=>{
            const room=Object.keys(config.ages).find(r=>k.age>=config.ages[r][0]&&k.age<=config.ages[r][1])
            return `<article><div class="portrait">${k.picture?`<img data-photo="${k.id}" data-child alt="${esc(k.name)}">`:'<span>Foto pendiente</span>'}
            <b>${k.age} ${k.age===1?'año':'años'}</b></div>
            <div class="details"><h3>${esc(k.name)}</h3><p>${fmt(k.birth)}</p>
            <div class="flex items-center justify-between gap-2 flex-wrap">${room?`<span class="area area${room}">${config.rooms[room]}</span>`:'Fuera de rango'}${lead?btn('Editar','record',k.id):''}</div></div></article>`
        }).join('')}</div>${data.directory.length?'':empty('Todavía no hay fichas registradas.')}`
}

let filter='',filterRole='',directoryTimer,directoryRequest,userRequest=0
function filterUsers(){
    filter=$('#userFilter').value
    filterRole=$('#roleFilter').value
    const seq=++userRequest
    directoryRequest?.abort()
    clearTimeout(directoryTimer)
    $('#userResults').setAttribute('aria-busy','true')
    directoryTimer=setTimeout(async()=>{
        try{
            directoryRequest=new AbortController()
            const result=await api('filterUsers',{filter,filterRole},directoryRequest.signal)
            if(seq!==userRequest||!$('#userResults'))return
            $('#userResults').removeAttribute('aria-busy')
            data.users=result.users
            $('#userResults').innerHTML=userRows()
            photos()
        }catch(err){
            if(seq===userRequest&&$('#userResults'))$('#userResults').textContent=err.message
        }
    },130)
}
function users(){
    return header('Equipo EBI',btn('+ Usuario','user','','primary'))+
        `<article><div class="filters">
        <label>Buscar usuario<input type="search" id="userFilter" maxlength="201" placeholder="Nombre, cédula o rol" value="${esc(filter)}"></label>
        <label>Rol<select id="roleFilter">${options([['','Todos los roles'],...['Administrador','Líder','Miembro'].map(v=>[v,v])],filterRole)}</select></label>
        ${btn('Limpiar','clearUsers')}</div>
        <div id="userResults" aria-live="polite">${userRows()}</div></article>`
}
const monthChoices=()=>months.map((m,i)=>[i+1,m])
let periodMonth,periodYear,periodDay
function periodPanel(){
    if(periodDay!==day){
        periodDay=day
        periodMonth=+day.slice(5,7)
        periodYear=+day.slice(0,4)
    }
    return header('Totales de ambos servicios')+`<article>
        <div class="filters" id="periodFilters">
        ${select('Período','periodMonth',[[0,'Año completo'],...monthChoices()],periodMonth)}
        ${input('Año','periodYear',periodYear,'number','min="1900" max="9999" required')}</div>
        <div id="periodResults" aria-live="polite"></div></article>`
}
let totalRequest=0
async function loadTotals(){
    const target=$('#periodResults'),seq=++totalRequest
    const year=$('#periodFilters input')
    if(!year.checkValidity()){
        target.textContent='Ingresa un año de cuatro dígitos.'
        return
    }
    periodYear=+year.value
    periodMonth=+$('#periodFilters select').value
    target.textContent='Calculando…'
    try{
        const {totals:[headers,rows]}=await api('totals',{year:periodYear,month:periodMonth,period:periodMonth?'month':'year'})
        if(seq!==totalRequest)return
        const total=rows.pop()
        const display=(h,v)=>h==='Ofrendas USD'?cash(v):v
        target.innerHTML=`<div class="metrics">${headers.slice(1).map((h,i)=>`<div>${h}<strong>${display(h,total[i+1])}</strong></div>`).join('')}</div>
        <p>Nuevos cuenta la primera asistencia confirmada de cada niño. Los totales únicos cuentan a cada persona una vez en el período.</p>
        <details><summary>Desglose por ${periodMonth?'domingo':'mes'}</summary>
        <div class="report-scroll"><table><thead><tr>${headers.map(h=>`<th>${h}</th>`).join('')}</tr></thead>
        <tbody>${rows.map(r=>`<tr>${r.map((v,i)=>`<td data-label="${headers[i]}">${display(headers[i],v)}</td>`).join('')}</tr>`).join('')}</tbody></table></div></details>`
    }catch(err){target.textContent=err.message}
}
function reportDialog(){
    let body=''
    if(page==='Usuarios')body=hidden('filter',filter)+hidden('filterRole',filterRole)+'<p>Incluye los usuarios que coinciden con los filtros actuales y el total por rol.</p>'
    else if(page==='Niños')body=hidden('filter',$('#search').value)+'<p>Incluye las fichas de la búsqueda actual y el total por aula según la edad de hoy.</p>'
    else{
        const summary=page==='Resumen'
        if(!lead&&page==='Asistencia'&&!data.teacher)return toast('Selecciona tu servicio y aula asignados para exportar.')
        if(lead||page!=='Bioseguridad'){
            body=select('Período','period',[['day','Domingo · '+fmt(day)],['month','Mes completo'],['year','Año completo']],summary?(periodMonth?'month':'year'):'day')+
                input('Año','year',summary?periodYear:day.slice(0,4),'number','min="1900" max="9999" required')+
                select('Mes','month',monthChoices(),summary&&periodMonth?periodMonth:+day.slice(5,7))
        }
        if(lead&&['Turnos','Bioseguridad','Asistencia'].includes(page))
            body+=select('Servicio','serviceFilter',[[0,'Ambos servicios'],[1,services[1]],[2,services[2]]],0)
        if(lead&&page==='Asistencia')body+=select('Aula','roomFilter',config.rooms.map((v,i)=>[i,i?v:'Todas las aulas']),0)
        if(!lead)body+=`<p>Solo incluye tus asignaciones de ${services[service]} · ${page==='Bioseguridad'?fmt(day):config.rooms[room]}.</p>`
        if(page==='Turnos')body+='<p>El cuadro incluye el devocional de Enseñanzas y los integrantes por servicio y aula.</p>'
        if(summary)body+='<p>Incluye totales, enseñanzas, turnos, asistencia, desglose por aula y ofrendas.</p>'
    }
    dialog('Exportar · '+page,'export',body,'Descargar Excel')
}
function downloadReport(blob,values){
    const period=values.get('period')
    const label=period==='year'?values.get('year'):period==='month'?values.get('year')+'-'+values.get('month').padStart(2,'0'):period==='day'?day:config.today
    const link=document.createElement('a')
    link.href=URL.createObjectURL(blob)
    link.download=`EBIsoft-${page}-${label}.xlsx`
    link.click()
    setTimeout(()=>URL.revokeObjectURL(link.href),60000)
    modal.close()
}

function userRows(){
    if(!data.users.length)return empty('No hay usuarios con esos filtros.')
    return `<p>${data.users.length} resultado${data.users.length===1?'':'s'}</p>${data.users.map(u=>{
            const canManage=me.role==='Administrador'||u.role==='Miembro'
            const buttons=canManage?btn('Editar','user',u.id)+(u.id!==me.id?btn('Restablecer clave','reset',u.id):''):''
            return row(`${avatar(u)}<b>${esc(u.name)}</b><p>${esc(u.cedula)} · ${esc(u.phone)} · ${u.role}${u.active?'':' · Inactivo'}</p>`,buttons)
        }).join('')}`
}
function dialog(title,action,body,submit='Guardar'){
    modal.classList.toggle('wide',['lesson','user','profile','child','present','entry','password','arrival','shift','import'].includes(action))
    modal.innerHTML=header(title,btn('Cerrar','close'))+`<form data-do="${action}">${body}<p id="error" role="alert" hidden></p>${action?`<button>${submit}</button>`:''}</form>`
    decorateDates(modal)
    if(!modal.open)modal.showModal()
    hints()
    const first=modal.querySelector('input:not([type=hidden],[type=date],[type=file]):enabled,textarea:enabled')||modal.querySelector('select:enabled,input[type=file]')
    first?.focus()
    if(first?.type==='search'&&first.value)first.select()
    if($('#lookup')&&!$('#lookup').disabled)lookup($('#lookup'),true)
}
const hidden=(key,val)=>`<input type="hidden" name="${key}" value="${esc(val)}">`
function hints(){
    const f=$('dialog form')?.elements
    if(f?.period){
        for(const key of ['year','month']){
            const hide=f.period.value==='day'||(key==='month'&&f.period.value==='year')
            f[key].disabled=hide
            f[key].parentElement.hidden=hide
        }
    }
    if(f?.status){
        for(const key of ['actual','arrival']){
            const hide=key==='actual'?f.status.value!=='cover':!['normal','cover'].includes(f.status.value)
            f[key].disabled=hide
            f[key].parentElement.hidden=hide
            if(key==='actual')$('#lookup').disabled=hide
        }
    }
}
modal.onchange=e=>{
    hints()
    if(['day','status'].includes(e.target.name)&&$('#lookup')&&!$('#lookup').disabled)lookup($('#lookup'),true)
}
async function act(action,arg){
    // Al asignar, arg identifica el aula, nunca un turno existente.
    const needsShift=action==='shift'||action==='arrival'
    const t=needsShift?data.team.find(x=>x.id===Number(arg)):null
    if(needsShift&&!t)return toast('Este turno ya no está disponible.')

    switch(action){
        case 'report':return reportDialog()
        case 'clearUsers':
            $('#userFilter').value=$('#roleFilter').value=''
            $('#userFilter').focus()
            return filterUsers()
        case 'retry':return location.reload()
        case 'close': return modal.close()
        case 'menu':return toggleMenu(!menuOpen)
        case 'editProfile':return dialog('Editar perfil','profile',profile(me))
        case 'password':return dialog('Cambiar contraseña','password',input('Contraseña actual','current','','password')+input('Nueva contraseña','password','','password','required minlength="8"'))
        case 'logout':stream?.close();await api('logout');return location.reload()
        case 'install':return installApp()
        case 'push':return enablePush()
        case 'unpush':return disablePush()
        case 'testPush':return toast((await api('testPush',{endpoint:deviceSubscription.endpoint})).message)
        case 'lesson':{
            const l=arg?{}:lesson
            return dialog('Enseñanza','lesson',input('Domingo','day',day,'date','required min="1900-01-07" step="7"')+
                input('Título de la clase','titulo',l.title)+input('Temática','tematica',l.topic,'text','')+
                `<label>Tema general del mes (opcional)<input type="text" name="serie" value="${esc(l.series)}" maxlength="180" placeholder="Ej. DESCUBRO A DIOS Y CONFÍO EN ÉL"><span class="help">Tema que une las clases de ese mes.</span></label>`+
                `<label class="lesson-notes">Notas<textarea name="notas" maxlength="500">${esc(l.notes)}</textarea></label>`+
                picker('devocional',l.devotional,l.devotional_id,l.devotional_id)+
                '<p>Puedes dejar el devocional pendiente. Si ya hay clase ese domingo, se actualizará.</p>')
        }
        case 'editArea':return editArea(Number(arg))
        case 'add':return addTeam(Number(arg))
        case 'shift':{
            const r=t.room
            return dialog('Editar turno','shift',`<p>${fmt(day)} · ${services[service]}<br>${roomName(r)} · Puesto ${t.slot}${t.slot===1&&r?' · Responsable':''}</p>`+
                hidden('aula',r)+hidden('servicio',service)+hidden('puesto',t.slot)+picker('cedula',t.name,t.cedula,t.planned,0,r)+btn('Quitar del turno','remove',t.id))
        }
        case 'remove':
            if(!confirm('¿Quitar este puesto de la planificación?'))return
            await api(action,{id:arg});modal.close();break
        case 'arrival':return dialog(esc(t.name),'arrival',hidden('id',arg)+
            select('Estado','status',[['normal','Llegó la persona asignada'],['cover','Reemplazo'],['absent','Nadie cubrió'],['pending','Restablecer a pendiente']],t.absent?'absent':t.actual&&t.actual!==t.planned?'cover':'normal')+
            picker('actual',t.actual!==t.planned?t.replacement:'',t.actual!==t.planned?t.actual:'',t.actual!==t.planned?t.actual:0,t.planned,t.room)+
            input('Hora de llegada','arrival',t.arrival?.slice(0,5)??churchTime(),'time'))
        case 'money':return dialog('Ofrenda','money',`<p>${roomName(room)} · ${services[service]}</p>`+input('Monto en USD','amount',amount(service,room),'text','required inputmode="decimal"'))
        case 'child':return dialog('Nuevo niño',arg,`<p>${roomName(room)} · ${fmt(day)}</p>`+hidden('on',1)+childFields(),arg==='entry'?'Registrar ingreso':'Registrar presente')
        case 'entry':case 'present':{
            const [id,on]=arg.split(',')
            await api(action,{id,on});break
        }
        case 'record':{
            const k=data.directory.find(k=>k.id==arg)
            return dialog(k?'Editar ficha':'Nuevo niño','child',hidden('id',arg)+childFields(k),'Guardar ficha')
        }
        case 'reset':{
            const u=data.users.find(u=>u.id==arg)
            return dialog('Restablecer clave','reset',hidden('id',arg)+`<p>¿Usar la cédula como nueva contraseña de <b>${esc(u.name)}</b>? Se cerrarán todas sus sesiones.</p>`,'Restablecer clave')
        }
        case 'user':{
            const u=data.users.find(u=>u.id==arg)||{}
            return dialog(arg?'Editar usuario':'Nuevo usuario','user',hidden('id',arg)+
            `<label>Cédula<input type="text" name="cedula" value="${esc(u.cedula)}" inputmode="numeric" required pattern="[0-9]{10}" maxlength="10" aria-describedby="cedulaStatus"><span id="cedulaStatus" role="status"></span></label>`+profile(u)+
            (me.role==='Administrador'?select('Rol','role',['Miembro','Líder','Administrador'].map(r=>[r,r]),u.role):hidden('role','Miembro')+'<p>Rol · Miembro</p>')+(arg?select('Estado','active',[[1,'Activo'],[0,'Inactivo']],u.active):'')+
            (arg?'':'<p>La contraseña inicial será la cédula del usuario.</p>'))
        }
        case 'excel':return dialog('Importar Excel','import',hidden('type',arg)+`<p>Una fila por ${arg==='lesson'?'domingo. En devocional escribe la cédula de 10 dígitos del responsable o deja la celda vacía. Serie es el tema general del mes.':'puesto. Servicio 1 o 2, aula 0 para Bioseguridad o 1 a 4, puesto 1 a 20 y cédula de 10 dígitos. El puesto 1 es el responsable. Se actualizan los puestos coincidentes.'} Escribe el domingo como AAAA-MM-DD. Máximo 1000 filas.</p>`+btn('Descargar plantilla .xlsx','template',arg)+input('Libro de Excel','file','','file','required accept=".xlsx"'),'Importar y actualizar')
        case 'template':{
            const a=document.createElement('a')
            a.href=URL.createObjectURL(await api('template',{type:arg}))
            a.download=(arg==='lesson'?'clases':'turnos')+'.xlsx'
            a.click()
            setTimeout(()=>URL.revokeObjectURL(a.href),10000)
            return
        }
        case 'page':if(compact.matches)menuOpen=false;page=arg;window.scrollTo(0,0);break
        case 'date':day=arg;break
        case 'goto':day=arg.split(',')[0];service=Number(arg.at(-1));break
        case 'week':day=shiftDate(day,Number(arg));break
        case 'auto':manualDay='';break
        case 'service':service=Number(arg);if(page==='Bioseguridad')manualDay=day;break
        case 'room':room=Number(arg);break
    }
    await refresh()
}
document.onclick=e=>{
    const b=e.target.closest('[data-action]')
    if(b)guard(()=>act(b.dataset.action,b.dataset.arg))
}
document.onchange=e=>{
    if(e.target.id==='roleFilter')filterUsers()
    if(e.target.closest('#periodFilters'))loadTotals()
    if(e.target.name==='photo' && modal.open && $('.photo-preview')){
        const img=$('.photo-preview'), file=e.target.files[0]
        img.hidden=!file
        if(file){
            const url=URL.createObjectURL(file)
            img.onload=img.onerror=()=>URL.revokeObjectURL(url)
            img.src=url
        }
    }
    if(e.target.id==='day' && e.target.value)guard(()=>act('date',shiftDate(e.target.value,(7-new Date(e.target.value).getUTCDay())%7)))
}
document.oninput=e=>{
    if(e.target.matches('input[type=text],input[type=search],textarea')&&!e.isComposing){
        const el=e.target,pos=el.selectionStart
        el.value=el.value.toLocaleUpperCase('es')
        el.setSelectionRange(pos,pos)
    }
    if(e.target.name==='cedula'&&e.target.form?.dataset.do==='user')validateCedula(e.target)
    if(e.target.id==='userFilter')filterUsers()
    if(e.target.id==='lookup')lookup(e.target)
    if(e.target.id==='search')for(const child of $('#kids').children)child.hidden=!(child.querySelector('h3')||child).textContent.toLowerCase().includes(e.target.value.trim().toLowerCase())
}
document.onsubmit=e=>{
    e.preventDefault()
    guard(async()=>{
        const action=e.target.dataset.do,values=new FormData(e.target)
        if(values.get('photo')?.size)await preparePhoto(values)
        if(!values.has('members') && $('#lookup') && modal.open && !$('#lookup').disabled && !$('#picked').value && ($('#picked').name!=='devocional'||$('#lookup').value.trim()))throw Error('Selecciona un integrante de los resultados.')
        const result=await api(action,values)
        if(action==='export')return downloadReport(result,values)
        if(action==='profile'||action==='password'||(action==='user' && +values.get('id')===me.id))return location.reload()
        if(action==='login')return start()
        if(action==='lesson')day=values.get('day')
        modal.close()
        await refresh()
        if(result.message?.length>115)dialog(action==='import'?'Importación completada':'Planificación guardada','',`<p class="warnings">${esc(result.message)}</p>`)
        else toast(result.message||'Guardado')
    })
}

let stream,searchTimer,liveTimer
function connect(){
    stream?.close()
    stream=new EventSource('events.php?today='+config.today)
    stream.addEventListener('midnight',e=>{
        if(!lead&&page==='Bioseguridad'){
            modal.close()
            calendar.close()
            page='Inicio'
        }
        config.today=e.data
        connect()
        const update=()=>busy||modal.open||calendar.open?setTimeout(update,500):guard(async()=>{await refresh();birthdayWelcome()})
        update()
    })
    stream.addEventListener('expired',()=>location.reload())
    stream.onmessage=e=>{
        clearTimeout(liveTimer)
        let checked=false
        const sync=async()=>{
            if(data.revision>=Number(e.data))return
            if(!busy&&!checked&&!lead&&page==='Bioseguridad'&&modal.open){
                const originalService=service
                try{
                    const access=await api('bioAccess')
                    checked=true
                    if(page==='Bioseguridad'&&service===originalService&&!access.bio){
                        calendar.close()
                        modal.close()
                    }
                }catch{liveTimer=setTimeout(sync,2000);return}
            }
            if(busy||modal.open||calendar.open){liveTimer=setTimeout(sync,350);return}
            guard(async()=>{
                try{await refresh()}
                catch(err){liveTimer=setTimeout(sync,2500);throw err}
            })
        }
        sync()
    }
}
function profile(u){
    return input('Nombres','first_name',u.first_name)+input('Apellidos','last_name',u.last_name)+
        input('Fecha de nacimiento','birth',u.birth,'date','max="'+config.today+'"')+
        input('Teléfono','phone',u.phone,'tel','maxlength="24"')+
        input(u.picture?'Reemplazar foto':'Foto','photo','','file','accept="image/jpeg,image/png,image/webp"')
}
async function preparePhoto(values){
    const image=await createImageBitmap(values.get('photo'))
    const canvas=document.createElement('canvas'),side=Math.min(image.width,image.height)
    canvas.width=canvas.height=values.has('name')?448:256
    canvas.getContext('2d').drawImage(image,(image.width-side)/2,(image.height-side)/2,side,side,0,0,canvas.width,canvas.height)
    image.close()
    values.set('photo',await new Promise(resolve=>canvas.toBlob(resolve)),'foto.png')
}
function badge(n){return `<span class="area area${n}">${roomName(n)}</span>`}
function avatar(u,id=u.id){
    return u.picture?`<img class="avatar" data-photo="${id}" alt="">`:''
}

const thumbCache=new Map(),pendingPhotos=new Set()
let photoRevision,photoTimer,loadingPhotos=false
const photoObserver=new IntersectionObserver(entries=>{
    for(const {target,isIntersecting} of entries){
        if(!isIntersecting)continue
        photoObserver.unobserve(target)
        if(!target.isConnected)continue
        if(target.hasAttribute('data-child')){
            api('childPhoto',{id:target.dataset.photo}).then(r=>target.src='data:image/png;base64,'+r.image).catch(()=>target.hidden=true)
        }else{
            pendingPhotos.add(target)
            clearTimeout(photoTimer)
            photoTimer=setTimeout(loadPhotos,35)
        }
    }
})
async function loadPhotos(){
    if(loadingPhotos)return
    const ids=new Set()
    for(const img of pendingPhotos){
        if(!img.isConnected)pendingPhotos.delete(img)
        else if(!thumbCache.has(img.dataset.photo))ids.add(img.dataset.photo)
        if(ids.size===12)break
    }
    const revision=photoRevision
    loadingPhotos=true
    try{
        if(ids.size){
            const {images}=await api('thumbnails',{ids:[...ids].join(',')})
            if(revision!==photoRevision)return
            for(const id of ids)thumbCache.set(id,images[id]||null)
        }
        for(const img of pendingPhotos){
            const key=img.dataset.photo
            if(!thumbCache.has(key))continue
            if(thumbCache.get(key))img.src=thumbCache.get(key)
            else img.hidden=true
            pendingPhotos.delete(img)
        }
        while(thumbCache.size>160)thumbCache.delete(thumbCache.keys().next().value)
    }catch{
        for(const img of pendingPhotos)if(ids.has(img.dataset.photo)){
            pendingPhotos.delete(img)
            img.hidden=true
        }
    }finally{
        loadingPhotos=false
        if(pendingPhotos.size)setTimeout(loadPhotos,20)
    }
}
function photos(root=document){
    if(photoRevision!==data.revision){
        thumbCache.clear()
        photoRevision=data.revision
    }
    root.querySelectorAll('[data-photo]:not([src])').forEach(img=>{
        if(!img.hasAttribute('data-child')&&thumbCache.get(img.dataset.photo))img.src=thumbCache.get(img.dataset.photo)
        else photoObserver.observe(img)
    })
}
let cedulaTimer,cedulaRequest
function validateCedula(el){
    clearTimeout(cedulaTimer)
    cedulaRequest?.abort()
    const status=$('#cedulaStatus'),value=el.value
    el.setCustomValidity('')
    status.textContent=''
    status.className='help'
    if(!/^\d{10}$/.test(value))return
    status.textContent='Verificando cédula…'
    cedulaTimer=setTimeout(async()=>{
        cedulaRequest=new AbortController()
        try{
            const {taken}=await api('checkCedula',{cedula:value,id:el.form.elements.id.value},cedulaRequest.signal)
            if(!el.isConnected||el.value!==value)return
            const msg=taken?'Esta cédula ya está registrada.':''
            el.setCustomValidity(msg)
            status.textContent=msg||'Cédula disponible'
            status.className=taken?'warn':'available'
        }catch(err){
            if(err.name!=='AbortError')status.textContent='Se comprobará al guardar.'
        }
    },100)
}
function picker(key,name,value,person,exclude=0,area=-1){
    const dev=key==='devocional'
    const title=dev?'Responsable del devocional · 08:20':key==='actual'?'Quién cubrió':'Integrante'
    return `<div class="member-picker"><label>${title}
    <input type="search" id="lookup" autocomplete="off" placeholder="Buscar por nombre${lead?' o cédula':''}" value="${esc(name)}" ${dev?'':'required'}></label>
    <input id="picked" type="hidden" name="${key}" data-person="${person||0}" data-area="${area}" data-exclude="${exclude}" value="${esc(value)}">
    <p class="warn" role="status" id="rotation"></p>
    <div id="matches" aria-live="polite"></div></div>`
}
let lookupVersion=0,lookupRequest
function rotationInfo(id,area,prior){
    const rooms=[...new Set(prior.filter(r=>r.person===Number(id)).map(r=>r.room))]
    if(!rooms.length)return ''
    const label=r=>r===-1?'Devocional':config.rooms[r]
    return rooms.includes(Number(area))?`Repite ${label(Number(area))} del domingo anterior.`:
        `El domingo anterior sirvió en ${rooms.map(label).join(' y ')}.`
}
function lookup(el,keep=false){
    lookupRequest?.abort()
    clearTimeout(searchTimer)
    const version=++lookupVersion
    const chosen=$('#picked'),list=$('#matches'),warning=$('#rotation')
    const date=$('dialog [name=day]')?.value??day
    if(!keep)chosen.value=chosen.dataset.person=''
    const q=chosen.value?'':el.value.trim()
    list.replaceChildren()
    const warn=prior=>{
        const msg=rotationInfo(chosen.dataset.person,chosen.dataset.area,prior)
        warning.textContent=msg?msg+' Puedes mantener la asignación.':''
    }
    warn(date===day?data.previous:[])
    if(!date||new Date(date).getUTCDay()!==0){
        list.textContent='Elige un domingo para consultar el equipo.'
        return
    }
    if(q.length===1){list.textContent='Escribe al menos dos caracteres';return}
    if(chosen.value&&date===day)return
    list.textContent='Consultando equipo…'
    searchTimer=setTimeout(async()=>{
        try{
            lookupRequest=new AbortController()
            const knownPrior=lead&&date===day
            const result=await api('search',{q,day:date,knownPrior:knownPrior?1:0},lookupRequest.signal)
            const matches=result.matches,prior=knownPrior?data.previous:result.prior
            if(!el.isConnected||version!==lookupVersion)return
            list.replaceChildren()
            warn(prior)
            if(chosen.value)return
            const people=matches.filter(u=>u.id!=chosen.dataset.exclude)
            if(!people.length){
                list.textContent=q?'Sin coincidencias':'Sin sugerencias disponibles. Busca un integrante por nombre.'
                return
            }
            if(!q)list.innerHTML='<p> Sugerencias · Sin turno el domingo anterior y disponibles este domingo</p>'
            const grid=document.createElement('div')
            grid.className='choices grid'
            for(const u of people){
                const b=document.createElement('button')
                b.type='button'
                const note=rotationInfo(u.id,chosen.dataset.area,prior)
                b.innerHTML=avatar(u)+`<b>${esc(u.name)}</b>`+(u.cedula?`<span>${esc(u.cedula)}</span>`:'')+(note?`<span class="warn">${esc(note)}</span>`:'')
                if(el.addPerson){
                    b.dataset.id=u.id
                    b.insertAdjacentHTML('beforeend','<span class="option-state"></span>')
                    el.markOption(b)
                }
                b.onclick=()=>{
                    if(el.addPerson)return el.addPerson(u)
                    chosen.value=chosen.name==='cedula'?u.cedula:u.id
                    chosen.dataset.person=u.id
                    el.value=u.name
                    list.replaceChildren()
                    warn(prior)
                }
                grid.append(b)
            }
            list.append(grid)
            photos(grid)
        }catch(err){if(version===lookupVersion)list.textContent=err.message}
    },q?110:0)
}
const calendar=$('#calendar')
let targetDate,month,year
const months='Enero Febrero Marzo Abril Mayo Junio Julio Agosto Septiembre Octubre Noviembre Diciembre'.split(' ')
function decorateDates(root){
    for(const field of root.querySelectorAll('input[type=date]')){
        const wrap=document.createElement('span')
        wrap.className='date-field'
        field.replaceWith(wrap)
        wrap.append(field)
        wrap.insertAdjacentHTML('beforeend',`<button type="button" aria-label="Abrir calendario" data-calendar="field">${icon(2)}</button>`)
    }
}
function showMonth(){
    const sundays=targetDate.step==='7'
    const first=(new Date(year,month,1).getDay()+6)%7
    const length=new Date(year,month+1,0).getDate()
    const limit=targetDate.max||'9999-12-31'
    const years=Array.from({length:(sundays?Math.max(year,+config.today.slice(0,4)+20):+config.today.slice(0,4))-1899},(_,i)=>[1900+i,1900+i]).reverse()
    const days=Array.from({length},(_,i)=>{
        const value=iso(new Date(Date.UTC(year,month,i+1)))
        const ok=(!sundays||(first+i)%7===6)&&value<=limit
        const selected=value===targetDate.value
        return `<button type="button" data-value="${value}" aria-label="${fmt(value)}" aria-pressed="${selected}" class="${value===config.today?'today':''}" ${ok?'':'disabled'}>${i+1}</button>`
    })
    calendar.innerHTML=`<div class="flex items-center justify-between"><h2>${sundays?'Elegir domingo':'Elegir fecha'}</h2><button aria-label="Cerrar calendario" data-close>×</button></div>
    <div class="flex items-center gap-2 controls">
    <button aria-label="Mes anterior" data-step="-1" ${year===1900&&!month?'disabled':''}>‹</button>
    <select aria-label="Mes">${options(months.map((m,i)=>[i,m]),month)}</select>
    <select aria-label="Año">${options(years,year)}</select>
    <button aria-label="Mes siguiente" data-step="1" ${year===years[0][0]&&month===11?'disabled':''}>›</button></div>
    <div class="days grid">${['Lu','Ma','Mi','Ju','Vi','Sá','Do'].map(d=>`<span>${d}</span>`).join('')}${'<i></i>'.repeat(first)}${days.join('')}</div>
    <button class="quick w-full" data-value="${sundays?shiftDate(config.today,(7-new Date(config.today).getUTCDay())%7):config.today}">${sundays?'Ir al domingo de esta semana':'Hoy'}</button>`
}
document.addEventListener('click',e=>{
    const b=e.target.closest('[data-calendar]')
    if(!b||busy)return
    e.preventDefault()
    targetDate=b.dataset.calendar==='day'?$('#day'):b.previousElementSibling
    const d=new Date((targetDate.value||config.today)+'T12:00')
    month=d.getMonth()
    year=d.getFullYear()
    showMonth()
    calendar.showModal()
})
calendar.onchange=()=>{
    month=Number($('#calendar select').value)
    year=Number($('#calendar select:last-of-type').value)
    showMonth()
}
calendar.onclick=e=>{
    const b=e.target.closest('button')
    if(!b)return
    if(b.dataset.step){
        const next=new Date(year,month+Number(b.dataset.step),1)
        month=next.getMonth()
        year=next.getFullYear()
        showMonth()
        return
    }
    calendar.close()
    if(b.dataset.value){
        targetDate.value=b.dataset.value
        targetDate.dispatchEvent(new Event('change',{bubbles:true}))
    }
}
if('serviceWorker'in navigator)navigator.serviceWorker.register('sw.js')
window.addEventListener('online',()=>location.reload())
guard(async()=>{
    try{await start()}catch(error){
        app.innerHTML='<main><h1>EBIsoft sin conexión</h1><p>Para consultar y guardar registros necesitas conexión al servidor.</p>'+btn('Reintentar','retry')+'</main>'
        throw error
    }
})



let installEvent,installed=false,deviceSubscription=null,notificationsOn=false
const appleMobile=/iPhone|iPad|iPod/.test(navigator.userAgent)||(navigator.platform==='MacIntel'&&navigator.maxTouchPoints>1)
const standalone=()=>installed||navigator.standalone===true||matchMedia('(display-mode: standalone)').matches
window.addEventListener('beforeinstallprompt',event=>{
    event.preventDefault()
    installEvent=event
})
window.addEventListener('appinstalled',()=>{
    installed=true
    installEvent=null
    updateDeviceButtons()
})
function deviceButtons(){
    return row('EBIsoft en este dispositivo',standalone()?'<b class="enabled">Instalada</b>':btn('Instalar','install','','primary'))+
        row('Turnos y cumpleaños',notificationsOn?btn('Desactivar avisos','unpush'):btn('Activar notificaciones','push'))+
        (notificationsOn?row('<span class="enabled">Avisos activos</span>',btn('Enviar prueba','testPush')):'')+
        '<p>Recibirás recordatorios el jueves y el sábado desde las 08:00. Cerrar sesión desactiva los avisos en este dispositivo.</p>'
}
function updateDeviceButtons(){
    const panel=document.getElementById('device')
    if(panel)panel.innerHTML=deviceButtons()
}
async function installApp(){
    if(standalone())return updateDeviceButtons()
    if(!window.isSecureContext)return toast('Abre EBIsoft mediante HTTPS para instalarla.')
    if(installEvent){
        const event=installEvent
        installEvent=null
        await event.prompt()
        const result=await event.userChoice
        if(result.outcome==='accepted')toast('Instalación solicitada')
        return
    }
    const steps=appleMobile?['Abre EBIsoft en Safari y toca Compartir.','Elige Agregar a pantalla de inicio.','Activa Abrir como app web si aparece, toca Agregar y abre el icono de EBIsoft.']:
        ['Abre el menú ⋮ del navegador en Chrome o Edge.','Elige Instalar EBIsoft o Añadir a pantalla de inicio y luego Instalar.','Si ya está instalada, ábrela desde su icono.']
    dialog('Instalar EBIsoft','',steps.map((step,i)=>`<p><b>${i+1}.</b> ${step}</p>`).join(''))
}
async function checkPush(){
    if(!('serviceWorker'in navigator)||!('PushManager'in window)||!('Notification'in window)||Notification.permission!=='granted')return
    try{
        const reg=await navigator.serviceWorker.ready
        const sub=await reg.pushManager.getSubscription()
        if(!sub)return
        const result=await api('pushStatus',{endpoint:sub.endpoint})
        notificationsOn=result.enabled
        deviceSubscription=sub
        updateDeviceButtons()
    }catch{ /* Se puede reintentar desde Perfil. */ }
}
async function enablePush(){
    if(appleMobile&&!standalone())return installApp()
    if(!config.vapid)return toast('Falta configurar la clave VAPID del servidor.')
    if(!window.isSecureContext||!('Notification'in window)||!('PushManager'in window)||!navigator.serviceWorker)
        return toast('Abre la app con HTTPS en un navegador compatible.')
    if(await Notification.requestPermission()!=='granted')
        return toast('Permite las notificaciones de EBIsoft en la configuración de este dispositivo.')
    const reg=await navigator.serviceWorker.ready
    const subscription=await reg.pushManager.getSubscription()||await reg.pushManager.subscribe({userVisibleOnly:true,applicationServerKey:config.vapid})
    await api('subscribe',{sub:JSON.stringify(subscription)})
    deviceSubscription=subscription
    notificationsOn=true
    updateDeviceButtons()
    toast('Avisos activados. Pulsa Enviar prueba para comprobar la entrega.')
}
async function disablePush(){
    await api('unsubscribe',{endpoint:deviceSubscription.endpoint})
    notificationsOn=false
    deviceSubscription=null
    updateDeviceButtons()
    toast('Avisos desactivados en este dispositivo')
}
function birthdayWelcome(){
    const people=data.birthdays
    if(!people.length||modal.open||calendar.open)return
    const key='ebi-celebration-'+me.id
    const stamp=config.today+'-'+people.map(p=>p.id).sort().join('-')
    try{if(localStorage.getItem(key)===stamp)return}catch{}
    const self=people.some(person=>person.id===me.id)
    const others=people.filter(person=>person.id!==me.id)
    const names=new Intl.ListFormat('es').format(others.map(u=>u.name))
    const title=self?'¡Feliz cumpleaños!':'¡Hoy celebramos!'
    const card=document.querySelector('#birthday')
    card.innerHTML=`<canvas aria-hidden="true"></canvas><div class="greeting">
        <img src="icon192.png" alt="EBI">
        <small>Escuela Bíblica Infantil</small>
        <h2 id="greeting-title">${title}</h2>
        <strong>${esc(self?me.name:names)}</strong>
        <p>${self?'Que Dios bendiga tu vida y te llene de alegría en este nuevo año. ¡Gracias por ser parte de la EBI!':
        others.length===1?'Hoy es su cumpleaños. ¡Envíale un saludo y celebra su vida con nosotros!':'Hoy cumplen años. ¡Envíales un saludo y celebra sus vidas con nosotros!'}</p>
        ${self&&names?`<p>También celebramos a ${esc(names)}.</p>`:''}
        <button type="button">${self?'¡Gracias!':'Continuar'}</button></div>`
    card.querySelector('button').onclick=()=>card.close()
    card.showModal()
    try{localStorage.setItem(key,stamp)}catch{}
    if(!matchMedia('(prefers-reduced-motion: reduce)').matches)confetti(card)
}
function confetti(card){
    const canvas=card.querySelector('canvas'),ctx=canvas.getContext('2d')
    if(!ctx)return
    const w=canvas.clientWidth,h=canvas.clientHeight,scale=Math.min(devicePixelRatio,2)
    canvas.width=w*scale
    canvas.height=h*scale
    ctx.scale(scale,scale)
    const colors=['#fdc341','#ec86c3','#68dab6','#8299ff','#fff','#34b6fc']
    const pieces=Array.from({length:125},(_,i)=>{
        const sign=i%2?1:-1
        return {x:sign===1?0:w,y:h*.67,vx:sign*(35+Math.random()*w*.47),vy:-h*(.7+Math.random()*.95),spin:Math.random()*11+3,delay:Math.random()*.7,color:colors[i%colors.length]}
    })
    const start=performance.now()
    function draw(now){
        const elapsed=(now-start)/1000
        ctx.clearRect(0,0,w,h)
        if(!card.open||elapsed>4.5)return
        for(const p of pieces){
            const t=elapsed-p.delay
            if(t<0)continue
            const y=p.y+p.vy*t+.53*h*t*t
            if(y>h+10)continue
            ctx.save()
            ctx.translate(p.x+p.vx*t+10*Math.sin(p.spin*t),y)
            ctx.rotate(t*p.spin)
            ctx.fillStyle=p.color
            ctx.fillRect(-4,-3,9,7*Math.cos(p.spin*t))
            ctx.restore()
        }
        requestAnimationFrame(draw)
    }
    requestAnimationFrame(draw)
}

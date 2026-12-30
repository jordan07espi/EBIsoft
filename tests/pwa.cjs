
const {chromium}=require('playwright')
const assert=require('node:assert/strict')
;(async()=>{
 const browser=await chromium.launchPersistentContext('',{channel:'msedge',headless:true,viewport:{width:390,height:844}})
 try{
    const p=await browser.newPage()
    p.setDefaultTimeout(8000)
    p.on('pageerror',e=>console.error(e.message))
    const click=name=>p.getByRole('button',{name,exact:true}).first().click()
    await p.goto('http://localhost:8098/')
    const testUser='0000000007'
    await p.fill('[name=cedula]',testUser)
    await p.fill('[name=password]',testUser)
    await click('Iniciar sesión →')
    await p.waitForSelector('main')
    await p.evaluate(()=>navigator.serviceWorker.ready.then(()=>true))
    const cdp=await p.context().newCDPSession(p)
    await cdp.send('Page.enable')
    const checks=await cdp.send('Page.getInstallabilityErrors')
    console.log('Instalabilidad',checks)
    assert.deepEqual(checks.installabilityErrors,[])
    for(const n of [192,512]){
        const size=await p.evaluate(async n=>{
            const img=new Image()
            img.src='icon.php?size='+n
            await img.decode()
            return img.naturalWidth
        },n)
        assert.equal(size,n)
    }
    if(await p.locator('#birthday[open]').count())await p.locator('#birthday button').click()
    await click('Mi perfil')
    await p.waitForSelector('#device')
    await p.screenshot({path:'tests/pwa-profile.png',fullPage:true})
    await p.evaluate(()=>{
        const ev=new Event('beforeinstallprompt',{cancelable:true})
        ev.prompt=async()=>{window.promptCalled=true}
        ev.userChoice=Promise.resolve({outcome:'dismissed'})
        window.dispatchEvent(ev)
    })
    await click('Instalar')
    assert.equal(await p.evaluate(()=>window.promptCalled),true)
    await p.evaluate(async()=>{
        const reg=await navigator.serviceWorker.ready
        Object.defineProperty(Notification,'requestPermission',{value:async()=>'granted'})
        Object.defineProperty(reg.pushManager,'subscribe',{value:async()=>({
            endpoint:'https://fcm.googleapis.com/mock/7',keys:{auth:'mock',p256dh:'mock'}
        })})
    })
    await click('Activar notificaciones')
    await click('Enviar prueba')
    await p.waitForSelector('#toast:has-text("Prueba en cola")')
    await click('Desactivar avisos')
    await p.waitForSelector('button:has-text("Activar notificaciones")')
    await click('Editar perfil')
    await p.fill('dialog [name=birth]','1995-12-27')
    await click('Guardar')
    await p.waitForSelector('#birthday[open] canvas')
    await p.waitForTimeout(700)
    await p.screenshot({path:'tests/birthday.png'})
    assert.ok(await p.locator('#birthday canvas').evaluate(c=>c.getContext('2d').getImageData(0,0,c.width,c.height).data.some(v=>v>0)))
    await click('¡Gracias!')
    await p.reload()
    await p.waitForSelector('main')
    assert.equal(await p.locator('#birthday[open]').count(),0)
    console.log('OK PWA, instalación simulada, iconos, cumpleaños y confeti')
 }finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1})

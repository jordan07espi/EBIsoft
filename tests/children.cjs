
const {chromium}=require('playwright')
const assert=require('node:assert/strict')
;(async()=>{
 const browser=await chromium.launch({channel:'msedge',headless:true})
 try{
    const p=await browser.newPage({viewport:{width:375,height:812}})
    p.setDefaultTimeout(6000)
    const click=name=>p.getByRole('button',{name,exact:true}).first().click()
    const go=async name=>{await click('Menú');await click(name);await p.getByRole('heading',{name,level:1}).waitFor()}
    await p.goto('http://localhost:8098/')
    await p.fill('[name=cedula]','0000000005')
    await p.fill('[name=password]','0000000005')
    await click('Iniciar sesión →')
    await p.locator('#day').fill('2026-12-27')
    await p.waitForSelector('text=Navidad')
    await go('Usuarios')
    await click('+ Usuario')
    assert.equal(await p.locator('dialog [name=role]').inputValue(),'Miembro')
    assert.equal(await p.locator('dialog select').count(),0)
    await click('Cerrar')
    await go('Asistencia')
    if(!await p.getByText('ALTA EN AULA',{exact:true}).count()){
    await click('+ Nuevo niño')
    await p.fill('dialog [name=name]','Alta en aula')
    await p.fill('dialog [name=birth]','2023-03-03')
    await p.setInputFiles('dialog [name=photo]','public/icon192.png')
    await click('Registrar presente')
    await p.waitForSelector('text=ALTA EN AULA')
    }
    await go('Niños')
    await p.fill('#search','Alta en aula')
    await p.waitForSelector('.portrait img[src]:visible')
    assert.equal(await p.locator('.directory article:visible').count(),1)
    assert.equal(await p.evaluate(()=>document.body.scrollWidth<=innerWidth),true)
    console.log('OK líder, alta en asistencia, foto y búsqueda móvil')
 }finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1})

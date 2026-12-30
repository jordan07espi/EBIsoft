
const {chromium}=require('playwright')
;(async()=>{
const browser=await chromium.launch({channel:'msedge',headless:true})
try{
 const p=await browser.newPage({serviceWorkers:'block'})
 p.setDefaultTimeout(4000)
 await p.goto('http://localhost:8097/')
 await p.waitForSelector('.brand img')
 for(const width of [1366,375,320]){
    await p.setViewportSize({width,height:800})
    await p.screenshot({path:`tests/logo-${width}.png`,clip:{x:0,y:0,width:Math.min(width,520),height:width>740?330:210}})
 }
 await p.route('**/api.php*',r=>r.fulfill({json:{today:'2026-12-29',me:{name:'Demo',role:'Administrador'},rooms:[],mine:[],lessons:[],birthdays:[],summary:[],team:[]}}))
 await p.route('**/events.php*',r=>r.fulfill({status:204}))
 await p.reload()
 for(const width of [320,1366]){
    await p.setViewportSize({width,height:800})
    if(width===320)await p.click('#hamburger')
    await p.waitForSelector('#closeNav')
    await p.screenshot({path:`tests/menu-${width}.png`,clip:{x:0,y:0,width:300,height:135}})
 }
}finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1})

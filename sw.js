const prefix='ebi-shell-'+new URL(self.registration.scope).pathname+'-';
const cache=prefix+'12';
const assets=['./','app.css','tailwind.css','app.js','pwa.js','icon.php?size=180','icon.php?size=192','icon.php?size=512','land.svg','icon192.png','icon512.png','manifest.webmanifest'];
self.addEventListener('install',e=>e.waitUntil(caches.open(cache).then(c=>c.addAll(assets)).then(()=>self.skipWaiting())));
self.addEventListener('activate',e=>e.waitUntil((async()=>{
 for(const name of await caches.keys())if(name.startsWith(prefix)&&name!==cache)await caches.delete(name)
 await self.clients.claim()
})()));
self.addEventListener('fetch',e=>{
 if(e.request.method==='GET' && assets.some(a=>new URL(a,self.registration.scope).href===e.request.url)){
    e.respondWith(fetch(e.request).then(async r=>{
        if(r.ok) await (await caches.open(cache)).put(e.request,r.clone());
        return r;
    }).catch(()=>caches.match(e.request)));
 }
});
self.addEventListener('push',e=>{
 const text=e.data?.text()||'Tienes una actualización en tu planificación.'
 let message
 try{message=JSON.parse(text)}catch{message={body:text}}
 e.waitUntil(self.registration.showNotification('EBIsoft',{body:message.body,tag:message.tag,icon:'icon.php?size=192'}))
})
self.addEventListener('notificationclick',e=>{e.notification.close();e.waitUntil(clients.openWindow(self.registration.scope))});

const { chromium } = require('playwright');
(async()=>{
 const b=await chromium.launch(); const c=await b.newContext(); const p=await c.newPage();
 let dialog=false; p.on('dialog',d=>{dialog=true;d.dismiss();});
 await p.goto('' + (process.env.SEC_BASE || 'http://127.0.0.1:8000') + '/login'); await p.fill('input[name=email]','pekebuna@test.local'); await p.fill('input[name=password]','rahasia123');
 await Promise.all([p.waitForNavigation().catch(()=>{}),p.click('button[type=submit]')]);
 await p.goto('' + (process.env.SEC_BASE || 'http://127.0.0.1:8000') + '/portal'); await p.click('a[href="#asisten"]'); await p.waitForTimeout(600);
 for (const q of ['cara memilih bibit durian', '<img src=x onerror=window.__x=1> harga durian', '<script>window.__x=1</script>']) {
   await p.fill('.cbw-input', q); await p.press('.cbw-input','Enter'); await p.waitForTimeout(1800);
 }
 const txt = await p.$$eval('.cbw-msg, .cbw-bubble, [class*=cbw]', els=>els.map(e=>e.innerText).join(' | ').slice(0,300));
 const flag = await p.evaluate(()=>window.__x===1);
 const inj = await p.evaluate(()=>document.querySelectorAll('.cbw-panel img, .cbw-panel script, [class*=cbw] img[src="x"]').length);
 console.log('window.__x terset:',flag,'| dialog:',dialog,'| elemen img/script dalam widget:',inj);
 console.log('teks widget:',txt.slice(0,220));
 await b.close();
})();

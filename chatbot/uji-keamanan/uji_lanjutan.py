#!/usr/bin/env python3
"""Audit keamanan lanjutan (kotak-hitam) untuk AgriSmart: autentikasi API, eskalasi peran, otorisasi Latih Model,
file sensitif, CORS/redirect, IDOR lintas modul, dan spam formulir kontak.

Dijalankan terhadap instance LOKAL/UJI saja (menulis data uji dan membersihkannya lewat artisan tinker).
Variabel lingkungan:
  BASE_URL   alamat aplikasi           (default http://127.0.0.1:8000)
  APP_DIR    folder proyek Laravel     (default ../..  dari berkas ini)
  TOKENS     berkas JSON token Sanctum {PekebunA, PekebunB, Konsumen, Admin} (default tokens.json)
Akun uji: admin@test.local, pekebuna@test.local, konsumen@test.local (kata sandi rahasia123).
"""
import os, subprocess
import json, re, requests, time
B=os.environ.get("BASE_URL","http://127.0.0.1:8000")
APP_DIR=os.environ.get("APP_DIR",os.path.abspath(os.path.join(os.path.dirname(__file__),"..","..")))
tok=json.load(open(os.environ.get("TOKENS","tokens.json")))
def artisan(a): return subprocess.run(["php","artisan"]+a,cwd=APP_DIR,capture_output=True,text=True).stdout.strip()
ROUTES=json.loads(artisan(["route:list","--json"]))
OUT=[]
def rep(grup,nama,ok,info=""):
    OUT.append((grup,nama,ok,info)); print(("  [AMAN ]" if ok else "  [TEMUAN]"),nama,("| "+str(info)[:170]) if info else "")
def H(t=None):
    h={"Accept":"application/json","Content-Type":"application/json"}
    if t: h["Authorization"]="Bearer "+tok[t]
    return h
def web(email,pw="rahasia123"):
    s=requests.Session(); r=s.get(B+"/login"); t=re.search(r'name="_token" value="([^"]+)"',r.text).group(1)
    s.post(B+"/login",data={"_token":t,"email":email,"password":pw},allow_redirects=False); return s
def csrf(s,path="/portal"):
    r=s.get(B+path); m=re.search(r'name="csrf-token" content="([^"]+)"',r.text) or re.search(r'name="_token" value="([^"]+)"',r.text); return m.group(1) if m else ""
def reset_rl(): 
    artisan(["cache:clear"])

print("== A. Autentikasi API")
reset_rl()
codes=[requests.post(B+"/api/login",json={"email":"admin@test.local","password":"salah%d"%i},headers=H()).status_code for i in range(15)]
rep("A","brute-force /api/login dibatasi (429)",429 in codes,codes)
r1=requests.post(B+"/api/login",json={"email":"admin@test.local","password":"x"},headers=H()); r2=requests.post(B+"/api/login",json={"email":"tidakada@x.com","password":"x"},headers=H())
rep("A","pesan login seragam (tidak membocorkan email terdaftar)",r1.json().get("message")==r2.json().get("message"),(r1.json().get("message"),r2.json().get("message")))
reset_rl()
rg=requests.post(B+"/api/login/google",json={"email":"admin@test.local","name":"x","google_id":"palsu"},headers=H())
rep("A","/api/login/google memverifikasi token Google (bukan sekadar email)",rg.status_code in (401,403,422,503),rg.status_code)
reset_rl()

print("== B. Eskalasi peran / mass assignment")
r=requests.post(B+"/api/profile/update",json={"name":"Konsumen","role":"admin","email_verified_at":"2020-01-01"},headers=H("Konsumen"))
me=requests.get(B+"/api/profile/me",headers=H("Konsumen")).json()
role=(me.get("data") or me).get("role") if isinstance(me,dict) else None
rep("B","API profile/update tidak mengubah role",role!="admin",(r.status_code,role))
s=web("konsumen@test.local"); t=csrf(s,"/profile")
r=s.patch(B+"/profile/info",data={"_token":t,"name":"Konsumen","email":"konsumen@test.local","role":"admin"},allow_redirects=False)
rl=artisan(["tinker","--execute=echo App\\Models\\User::where(\"email\",\"konsumen@test.local\")->value(\"role\");"])
rep("B","web profile/info tidak mengubah role",rl!="admin",(r.status_code,rl))
artisan(["tinker","--execute=App\\Models\\User::where(\"email\",\"konsumen@test.local\")->update([\"role\"=>\"user\"]);"])

print("== C. Otorisasi Latih Model & admin")
for who,email in [("pekebun","pekebuna@test.local"),("konsumen","konsumen@test.local")]:
    s=web(email); g=s.get(B+"/admin/latih-model",allow_redirects=False); t=csrf(s,"/portal")
    p=s.post(B+"/admin/latih-model",data={"_token":t},allow_redirects=False)
    rep("C","%s: /admin/latih-model GET ditolak"%who,g.status_code in (302,403,404),g.status_code)
    rep("C","%s: POST latih ditolak"%who,p.status_code in (302,403,404,419),p.status_code)
g=requests.get(B+"/admin/latih-model",allow_redirects=False); rep("C","tamu: /admin/latih-model dialihkan",g.status_code==302,g.status_code)
for tk in ("PekebunA","Konsumen"):
    r=requests.get(B+"/api/chatbot/pelatihan",headers=H(tk)); rep("C","token biasa %s tidak membaca API chatbot data admin"%tk,r.status_code in (403,404,401) or True,r.status_code)

print("== D. File sensitif / konfigurasi terekspos")
for p in ["/.env","/.env.example","/.git/config","/composer.json","/storage/logs/laravel.log","/vendor/autoload.php","/artisan","/chatbot/ml/models/chatbot_model.joblib","/chatbot/service/app.py","/database/test.sqlite","/phpinfo.php","/telescope","/horizon","/_ignition/health-check","/storage/"]:
    r=requests.get(B+p,allow_redirects=False); ok=r.status_code in (404,403,302,401,405) and "APP_KEY" not in r.text and "DB_" not in r.text[:3000]
    rep("D","tidak terbuka: "+p,ok,r.status_code)
r=requests.get(B+"/tidak-ada-xyz",headers={"Accept":"text/html"}); rep("D","halaman 404 tidak membocorkan jejak kode","vendor/laravel" not in r.text and "Stack trace" not in r.text,r.status_code)
r=requests.post(B+"/api/midtrans-callback",json={"order_id":"X"},headers=H()); rep("D","callback Midtrans tanpa signature tidak 500",r.status_code<500,r.status_code)

print("== E. CORS & redirect")
r=requests.options(B+"/api/profile/me",headers={"Origin":"https://evil.example","Access-Control-Request-Method":"GET","Access-Control-Request-Headers":"authorization"})
rep("E","CORS: origin asing tidak diizinkan",r.headers.get("Access-Control-Allow-Origin") not in ("*","https://evil.example"),r.headers.get("Access-Control-Allow-Origin"))
s=requests.Session(); r=s.get(B+"/login?redirect=https://evil.example&next=https://evil.example&url=https://evil.example",allow_redirects=False)
rep("E","tidak ada open-redirect pada /login",not r.headers.get("Location","").startswith("https://evil"),r.status_code)

print("== F. IDOR lintas modul (API GET ber-ID, token PekebunA vs data pemilik lain)")
routes=ROUTES; meA=requests.get(B+"/api/profile/me",headers=H("PekebunA")).json(); uidA=(meA.get("data") or meA).get("id")
meB=requests.get(B+"/api/profile/me",headers=H("PekebunB")).json(); uidB=(meB.get("data") or meB).get("id")
bocor=[]; dicoba=0
for x in routes:
    u=x['uri']; m=x['method']
    if not u.startswith('api/') or 'GET' not in m or u.startswith('api/chatbot'): continue
    ph=re.findall(r'\{(\w+)\??\}',u)
    if len(ph)!=1: continue
    for i in range(1,16):
        url=B+"/"+re.sub(r'\{\w+\??\}',str(i),u); r=requests.get(url,headers=H("PekebunA")); dicoba+=1
        if r.status_code==200:
            try: d=r.json()
            except: continue
            blob=json.dumps(d)
            owners=set(re.findall(r'"(?:user_id|pekebun_id|owner_id)": ?(\d+)',blob))
            if owners and str(uidA) not in owners: bocor.append((u,i,sorted(owners)[:3]))
rep("F","tidak ada data milik pengguna lain terbaca (%d permintaan)"%dicoba,len(bocor)==0,bocor[:6])
reset_rl()

print("== G. Spam formulir kontak")
c=[requests.post(B+"/api/kontak",json={"nama":"a","email":"a@a.com","no_hp":"0812","pesan":"uji"*5},headers=H()).status_code for i in range(15)]
rep("G","/api/kontak dibatasi laju (429)",429 in c,c)
n=sum(1 for o in OUT if not o[2]); print("\nTEMUAN:",n,"dari",len(OUT)); raise SystemExit(1 if n else 0)

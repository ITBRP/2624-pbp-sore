// Copy file ini menjadi env.js di folder yang sama.
// URL relatif terhadap file env.js agar halaman utama dan halaman modul memakai API yang sama.
var base_url = new URL('../../be/', document.currentScript.src).href;

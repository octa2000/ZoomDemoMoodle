// mod/zoomforeducationv1/app/assets/boot-zoom.js
const cfg = window.__ZOOM_MEETING;

// util: carga un <script> plano y espera onload.
function loadScript(src) {
  return new Promise((resolve, reject) => {
    const s = document.createElement('script');
    s.src = src;
    s.async = false;
    s.onload = () => resolve();
    s.onerror = (e) => reject(e);
    document.head.appendChild(s);
  });
}

async function getSignature() {
  const u = cfg.signatureEndpoint
    || (cfg.wwwroot + '/mod/zoomforeducationv1/signature.php'
        + '?meetingNumber=' + encodeURIComponent(cfg.meetingNumber)
        + '&role=' + encodeURIComponent(cfg.role));
  const res = await fetch(u, { credentials: 'same-origin' });
  const data = await res.json();
  if (!data?.signature) throw new Error('No signature in response');
  return data.signature;
}

(async () => {
  // Orden requerido por el SDK (evita RequireJS/AMD):
  await loadScript('https://source.zoom.us/3.8.0/lib/vendor/lodash.min.js');
  await loadScript('https://source.zoom.us/3.8.0/lib/vendor/jquery.min.js');
  await loadScript('https://source.zoom.us/3.8.0/lib/vendor/react.min.js');
  await loadScript('https://source.zoom.us/3.8.0/lib/vendor/react-dom.min.js');
  await loadScript('https://source.zoom.us/3.8.0/zoom-meeting-3.8.0.min.js');

  // Preload wasm & preparar SDK
  // @ts-ignore
  ZoomMtg.setZoomJSLib('https://source.zoom.us/3.8.0/lib', '/av'); // ruta de WASM
  ZoomMtg.preLoadWasm();
  ZoomMtg.prepareJssdk();

  const sig = await getSignature();

  ZoomMtg.init({
    leaveUrl: cfg.wwwroot,
    success: () => {
      ZoomMtg.join({
        sdkKey: cfg.sdkKey,
        signature: sig,
        meetingNumber: cfg.meetingNumber,
        userName: cfg.fullname || 'Moodle User',
        passWord: cfg.password || '',
        success: () => console.log('✅ Joined'),
        error: (e) => console.error('❌ Join error', e)
      });
    },
    error: (e) => console.error('❌ Init error', e)
  });
})().catch(err => console.error('Boot Zoom error', err));

// amd/src/meeting.js
define([], function () {
  // --- CONFIG DE ZOOM (misma versión para todo) ---
  const SDK_VER = '2.18.0';
  const ZOOM_CDN = `https://source.zoom.us/${SDK_VER}`;
  const ZOOM_LIB_BASE = `${ZOOM_CDN}/lib`;
  const AV_PATH = '/av';

  let joined = false;
  let client = null;

  async function boot(opts) {
    const {
      sdkKey,
      signature,         // si viene vacío, lo buscamos del signatureEndpoint
      meetingNumber,
      password,
      fullname,
      signatureEndpoint, // URL a signature.php de tu plugin
      language = 'es-ES'
    } = opts;

    // 1) Cargar el bundle Embedded desde CDN
    await loadScript(`${ZOOM_CDN}/zoom-meeting-embedded.min.js`);

    // 2) Preparar WASM/AV (clave para que no salga "JsMediaSDK_Instance undefined")
    window.ZoomMtg.setZoomJSLib(ZOOM_LIB_BASE, AV_PATH);
    window.ZoomMtg.preLoadWasm();
    // En versiones nuevas puede llamarse prepareJssdk, este sigue funcionando:
    window.ZoomMtg.prepareWebSDK();

    // 3) Contenedor visible (debe existir y tener alto)
    const root = document.getElementById('zoom_meeting_root');
    if (!root) throw new Error('Falta #zoom_meeting_root en view.php');

    // 4) Crear cliente Embedded e iniciar UI
    const ZoomMtgEmbedded = window.ZoomMtgEmbedded;
    client = ZoomMtgEmbedded.createClient();

    await client.init({
      zoomAppRoot: root,
      language,
      customize: {
        video: { isResizable: true },
        toolbar: { visible: true },
      },
    });

    // 5) Evitar "Duplicated join operation (50122)"
    if (joined) return;
    joined = true;

    // 6) Obtener firma si no vino
    let sig = signature;
    if (!sig && signatureEndpoint) {
      sig = await fetchSignature(signatureEndpoint);
    }
    if (!sig) throw new Error('No hay signature para unirse a la reunión');

    // 7) Unirse
    await client.join({
      sdkKey,
      signature: sig,
      meetingNumber: String(meetingNumber),
      password: password || '',
      userName: fullname || 'Moodle User',
    });
  }

  // Helpers
  function loadScript(src) {
    return new Promise((resolve, reject) => {
      const s = document.createElement('script');
      s.src = src;
      s.async = true;
      s.onload = resolve;
      s.onerror = () => reject(new Error('No se pudo cargar ' + src));
      document.head.appendChild(s);
    });
  }

  async function fetchSignature(url) {
    const r = await fetch(url, { credentials: 'same-origin' });
    if (!r.ok) throw new Error('Signature endpoint devolvió ' + r.status);
    const data = await r.json().catch(() => ({}));
    // Acepta { signature: '...' } o string plano
    return typeof data === 'string' ? data : (data.signature || '');
  }

  return { boot };
});

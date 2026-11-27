const { app, BrowserWindow, Menu, ipcMain } = require('electron');
const fs = require('fs');
const path = require('path');

const DEFAULT_URL = process.env.ZBIZ_URL || 'http://146.235.224.99/zbiz_plus';

let mainWindow = null;

function getConfigPath() {
  return path.join(app.getPath('userData'), 'server-config.json');
}

function getServerUrl() {
  try {
    const raw = fs.readFileSync(getConfigPath(), 'utf8');
    const parsed = JSON.parse(raw);
    if (parsed && typeof parsed.url === 'string' && parsed.url.trim()) {
      return parsed.url.trim();
    }
  } catch (_) {
    // Fallback to default URL when config does not exist yet
  }
  return DEFAULT_URL;
}

function saveServerUrl(rawUrl) {
  const clean = typeof rawUrl === 'string' ? rawUrl.trim() : '';
  const parsed = new URL(clean);
  if (parsed.protocol !== 'http:' && parsed.protocol !== 'https:') {
    throw new Error('Protocolo inválido. Use http:// ou https://');
  }
  fs.mkdirSync(path.dirname(getConfigPath()), { recursive: true });
  fs.writeFileSync(getConfigPath(), JSON.stringify({ url: clean }, null, 2), 'utf8');
  return clean;
}

function createWindow() {
  mainWindow = new BrowserWindow({
    width: 1280,
    height: 820,
    minWidth: 1024,
    minHeight: 680,
    title: 'ZBIZ+ Enterprise Cloud & POS Suite',
    icon: path.join(__dirname, 'icon.png'),
    backgroundColor: '#020617',
    autoHideMenuBar: true,
    webPreferences: {
      preload: path.join(__dirname, 'preload.js'),
      nodeIntegration: false,
      contextIsolation: true,
      spellcheck: false,
    },
  });

  Menu.setApplicationMenu(null);

  mainWindow.webContents.setWindowOpenHandler(() => ({
    action: 'allow',
    overrideBrowserWindowOptions: {
      autoHideMenuBar: true,
      icon: path.join(__dirname, 'icon.png'),
    },
  }));

  mainWindow.loadURL(getServerUrl());

  mainWindow.webContents.on('did-fail-load', (event, errorCode, errorDescription, validatedURL, isMainFrame) => {
    if (!isMainFrame || errorCode === -3) return;
    console.error('Falha ao carregar URL:', errorCode, errorDescription, validatedURL);
    mainWindow.loadFile(path.join(__dirname, 'offline.html'));
  });

  mainWindow.webContents.on('before-input-event', (event, input) => {
    if (input.type !== 'keyDown') return;

    if (input.key === 'F11') {
      mainWindow.setFullScreen(!mainWindow.isFullScreen());
      event.preventDefault();
    } else if (input.key === 'F5') {
      const current = mainWindow.webContents.getURL();
      if (current.startsWith('file://')) {
        mainWindow.loadURL(getServerUrl());
      } else {
        mainWindow.reload();
      }
      event.preventDefault();
    } else if ((input.control || input.meta) && input.shift && input.key.toUpperCase() === 'S') {
      mainWindow.loadFile(path.join(__dirname, 'offline.html'));
      event.preventDefault();
    }
  });

  mainWindow.on('closed', () => {
    mainWindow = null;
  });
}

ipcMain.handle('get-server-url', () => getServerUrl());

ipcMain.handle('set-server-url', (_event, rawUrl) => {
  try {
    const clean = saveServerUrl(rawUrl);
    if (mainWindow) {
      mainWindow.loadURL(clean);
    }
    return { ok: true, url: clean };
  } catch (err) {
    return { ok: false, error: err.message || 'URL inválido' };
  }
});

ipcMain.handle('retry-load', () => {
  if (mainWindow) {
    mainWindow.loadURL(getServerUrl());
  }
  return true;
});

app.whenReady().then(() => {
  createWindow();

  app.on('activate', () => {
    if (BrowserWindow.getAllWindows().length === 0) createWindow();
  });
});

app.on('window-all-closed', () => {
  if (process.platform !== 'darwin') {
    app.quit();
  }
});

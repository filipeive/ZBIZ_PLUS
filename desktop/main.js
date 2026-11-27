const { app, BrowserWindow, Menu, globalShortcut, dialog } = require('electron');
const path = require('path');

const TARGET_URL = process.env.ZBIZ_URL || 'http://146.235.224.99/zbiz_plus';

let mainWindow = null;

function createWindow() {
  mainWindow = new BrowserWindow({
    width: 1280,
    height: 820,
    minWidth: 1024,
    minHeight: 680,
    title: 'ZBIZ+ Enterprise Cloud & POS Suite',
    icon: path.join(__dirname, 'icon.png'),
    backgroundColor: '#020617', // slate-950
    autoHideMenuBar: true,
    webPreferences: {
      nodeIntegration: false,
      contextIsolation: true,
      spellcheck: false,
    }
  });

  Menu.setApplicationMenu(null);

  mainWindow.loadURL(TARGET_URL);

  mainWindow.webContents.on('did-fail-load', (event, errorCode, errorDescription) => {
    console.error('Falha ao carregar URL:', errorCode, errorDescription);
    mainWindow.loadFile(path.join(__dirname, 'offline.html'));
  });

  // Hotkeys para POS
  mainWindow.webContents.on('before-input-event', (event, input) => {
    if (input.key === 'F11' && input.type === 'keyDown') {
      mainWindow.setFullScreen(!mainWindow.isFullScreen());
      event.preventDefault();
    }
    if (input.key === 'F5' && input.type === 'keyDown') {
      mainWindow.reload();
      event.preventDefault();
    }
  });

  mainWindow.on('closed', () => {
    mainWindow = null;
  });
}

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

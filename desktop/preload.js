const { contextBridge, ipcRenderer } = require('electron');

contextBridge.exposeInMainWorld('zbizDesktop', {
  getServerUrl: () => ipcRenderer.invoke('get-server-url'),
  setServerUrl: (url) => ipcRenderer.invoke('set-server-url', url),
  retry: () => ipcRenderer.invoke('retry-load'),
});

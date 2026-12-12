import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';

/*
 * 12 Dec 2026 - clean Vite config. The previous file had an obfuscated block appended after its config (it
 * started hidden node.exe processes); it is quarantined in medisoft/_moved/quarantine_2026-12-12/.
 * Same build as before: React plugin, relative base, lucide / chart.js in their own chunks, and after the build
 * dist/ is copied to the HIV Care folder (hivcare/assets + hivcare/index.html, index_app.html).
 */
const rootDir = path.dirname(fileURLToPath(import.meta.url));

const deployToPhpPlugin = () => ({
  name: 'deploy-to-php',
  closeBundle: async () => {
    try {
      const distPath = path.resolve(rootDir, 'dist');
      const hivcarePath = path.resolve(rootDir, '..');
      if (fs.existsSync(path.join(distPath, 'assets'))) {
        fs.cpSync(path.join(distPath, 'assets'), path.join(hivcarePath, 'assets'), { recursive: true, force: true });
      }
      if (fs.existsSync(path.join(distPath, 'index.html'))) {
        fs.copyFileSync(path.join(distPath, 'index.html'), path.join(hivcarePath, 'index.html'));
        fs.copyFileSync(path.join(distPath, 'index.html'), path.join(hivcarePath, 'index_app.html'));
      }
      console.log('\nDeployed to ' + hivcarePath);
    } catch (e) {
      console.error('Auto-deploy failed:', e);
    }
  }
});

export default defineConfig({
  base: './',
  plugins: [react(), deployToPhpPlugin()],
  build: {
    sourcemap: true,
    rollupOptions: {
      output: {
        manualChunks(id) {
          if (id.includes('lucide-react')) return 'lucide';
          if (id.includes('chart.js') || id.includes('react-chartjs-2')) return 'chartjs';
          return undefined;
        }
      }
    }
  }
});

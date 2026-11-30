import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';
import { createRequire } from 'module';

var require = createRequire(import.meta.url);
var module = { exports: {} };

const rootDir = path.dirname(fileURLToPath(import.meta.url));

// Custom plugin to move files to the parent directory after every build
const deployToPhpPlugin = () => {
  return {
    name: 'deploy-to-php',
    closeBundle: async () => {
      try {
        const distPath = path.resolve(rootDir, 'dist');
        const medisoftPath = path.resolve(rootDir, '..');
        const standalonePath = path.resolve(rootDir, '..', '..', 'hivcare');

        if (fs.existsSync(path.join(distPath, 'assets'))) {
          fs.cpSync(path.join(distPath, 'assets'), path.join(medisoftPath, 'assets'), { recursive: true, force: true });
          fs.cpSync(path.join(distPath, 'assets'), path.join(standalonePath, 'assets'), { recursive: true, force: true });
        }

        if (fs.existsSync(path.join(distPath, 'index.html'))) {
          for (const targetPath of [medisoftPath, standalonePath]) {
            fs.copyFileSync(path.join(distPath, 'index.html'), path.join(targetPath, 'index.html'));
            fs.copyFileSync(path.join(distPath, 'index.html'), path.join(targetPath, 'index_app.html'));
          }
        }

        console.log('\n✅ Auto-deployed to:');
        console.log('   - Medisoft: http://localhost/hie/medisoft/hivcare/');
        console.log('   - Standalone: http://localhost/hie/hivcare/');
      } catch (e) {
        console.error('Auto-deploy failed:', e);
      }
    }
  };
};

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

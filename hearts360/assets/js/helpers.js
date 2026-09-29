/* =============================================================================
   helpers.js — Pure-SVG chart drawing primitives
   -----------------------------------------------------------------------------
   These small functions are used by every chart on the dashboard, the
   patient-detail modal, and the care-encounter modal. They emit raw SVG
   into the supplied <svg> element so no chart library is required.
   ----------------------------------------------------------------------------- */

  function buildPath(data, x0, y0, w, h, min, max) {
    const step = w / (data.length - 1);
    return data.map((v, i) => {
      const x = x0 + i * step;
      const y = y0 + h - ((v - min) / (max - min)) * h;
      return (i === 0 ? 'M' : 'L') + x.toFixed(1) + ',' + y.toFixed(1);
    }).join(' ');
  }
  function buildPoints(data, x0, y0, w, h, min, max) {
    const step = w / (data.length - 1);
    return data.map((v, i) => ({
      x: x0 + i * step,
      y: y0 + h - ((v - min) / (max - min)) * h,
      v: v
    }));
  }
  function gridAndAxes(svg, x0, y0, w, h, yTicks, min, max) {
    const ns = 'http://www.w3.org/2000/svg';
    yTicks.forEach(t => {
      const y = y0 + h - ((t - min) / (max - min)) * h;
      const line = document.createElementNS(ns, 'line');
      line.setAttribute('x1', x0); line.setAttribute('x2', x0 + w);
      line.setAttribute('y1', y); line.setAttribute('y2', y);
      line.setAttribute('stroke', '#E4E7EC'); line.setAttribute('stroke-dasharray', '3,3');
      svg.appendChild(line);
      const tx = document.createElementNS(ns, 'text');
      tx.setAttribute('x', x0 - 6); tx.setAttribute('y', y + 4);
      tx.setAttribute('text-anchor', 'end');
      tx.setAttribute('font-size', '10'); tx.setAttribute('fill', '#6B7280');
      tx.textContent = t;
      svg.appendChild(tx);
    });
    months.forEach((m, i) => {
      const step = w / (months.length - 1);
      const x = x0 + i * step;
      const tx = document.createElementNS(ns, 'text');
      tx.setAttribute('x', x); tx.setAttribute('y', y0 + h + 16);
      tx.setAttribute('text-anchor', 'middle');
      tx.setAttribute('font-size', '10'); tx.setAttribute('fill', '#6B7280');
      tx.textContent = m;
      svg.appendChild(tx);
    });
  }
  function drawTargetBand(svg, x0, y0, w, h, lo, hi, min, max, color) {
    const ns = 'http://www.w3.org/2000/svg';
    const yHi = y0 + h - ((hi - min) / (max - min)) * h;
    const yLo = y0 + h - ((lo - min) / (max - min)) * h;
    const r = document.createElementNS(ns, 'rect');
    r.setAttribute('x', x0); r.setAttribute('y', yHi);
    r.setAttribute('width', w); r.setAttribute('height', yLo - yHi);
    r.setAttribute('fill', color); r.setAttribute('opacity', '0.08');
    svg.appendChild(r);
  }
  function drawLine(svg, data, x0, y0, w, h, min, max, color, fill = true, showLabels = false, labelSuffix = '', labelOffset = -8) {
    const ns = 'http://www.w3.org/2000/svg';
    const path = document.createElementNS(ns, 'path');
    path.setAttribute('d', buildPath(data, x0, y0, w, h, min, max));
    path.setAttribute('fill', 'none'); path.setAttribute('stroke', color);
    path.setAttribute('stroke-width', '2.2'); path.setAttribute('stroke-linejoin', 'round');
    svg.appendChild(path);
    if (fill) {
      const area = document.createElementNS(ns, 'path');
      const last = x0 + w; const baseY = y0 + h;
      const d = buildPath(data, x0, y0, w, h, min, max) + ` L${last},${baseY} L${x0},${baseY} Z`;
      area.setAttribute('d', d);
      area.setAttribute('fill', color); area.setAttribute('opacity', '0.08');
      svg.appendChild(area);
    }
    buildPoints(data, x0, y0, w, h, min, max).forEach(p => {
      const c = document.createElementNS(ns, 'circle');
      c.setAttribute('cx', p.x); c.setAttribute('cy', p.y);
      c.setAttribute('r', '3'); c.setAttribute('fill', color);
      const t = document.createElementNS(ns, 'title');
      t.textContent = p.v + labelSuffix;
      c.appendChild(t);
      svg.appendChild(c);

      if (showLabels) {
        const label = document.createElementNS(ns, 'text');
        label.setAttribute('x', p.x);
        label.setAttribute('y', p.y + labelOffset);
        label.setAttribute('text-anchor', 'middle');
        label.setAttribute('font-size', '10');
        label.setAttribute('font-weight', '700');
        label.setAttribute('fill', color);
        label.setAttribute('paint-order', 'stroke');
        label.setAttribute('stroke', '#FFFFFF');
        label.setAttribute('stroke-width', '3');
        label.setAttribute('stroke-linejoin', 'round');
        label.textContent = p.v + labelSuffix;
        svg.appendChild(label);
      }
    });
  }
  let chartsRendered = false;

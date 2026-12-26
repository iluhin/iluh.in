document.querySelectorAll('.ilus-clock[data-end]').forEach(root => {
  const tick = () => {
    if (!root.isConnected) return;
    const seconds = Math.ceil(Number(root.dataset.end) - Date.now()/1000);
    if (seconds <= 0) {
      root.textContent = root.dataset.done;
      root.hidden = !root.dataset.done;
      return;
    }
    const timer = root.querySelector('[role=timer]');
    const labels = ['дн.', 'ч.', 'мин.', 'сек.'].map(s => window.ilusText?.[s] || s);
    const values = [Math.floor(seconds/86400),Math.floor(seconds/3600)%24,Math.floor(seconds/60)%60,seconds%60];
    if (!timer.children.length) timer.replaceChildren(...labels.map(label => {
      const item = document.createElement('span');
      item.append(document.createElement('b'),label);
      return item;
    }));
    values.forEach((v,i) => {timer.children[i].firstChild.textContent = String(v).padStart(2,'0');});
    setTimeout(tick, 1000-Date.now()%1000+10);
  };
  tick();
});

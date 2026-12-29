/*! "Неиспользуемые файлы" screen: asks before a button that changes many files. Copyright (c) 2026 Ilya Anisimov. */
document.addEventListener("submit", (event) => {
  const text = event.submitter?.dataset.iufConfirm;
  if (text && !window.confirm(text)) event.preventDefault();
});

document.querySelectorAll('.ilus-compare > input').forEach(input => {
  const update = () => input.parentElement.style.setProperty('--split', input.value + '%');
  input.addEventListener('input', update);
  update();
});

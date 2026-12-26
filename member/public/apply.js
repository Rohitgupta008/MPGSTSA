// Used by every page with a file. Warns about a large file before sending, so nothing typed is lost. The server checks again.
document.querySelectorAll('input[type=file]').forEach(i => i.addEventListener('change', () => {
  const large = i.files[0] && i.files[0].size > i.dataset.max * 1048576;
  i.setCustomValidity(large ? i.dataset.large : '');
  if (large) i.reportValidity();
}));

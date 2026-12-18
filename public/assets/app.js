document.querySelectorAll('form[data-confirm]').forEach(form => {
    form.addEventListener('submit', event => {
        if (!confirm('¿Deseas eliminar este registro?')) event.preventDefault();
    });
});
const filtro = document.querySelector('#filtro');
if (filtro) filtro.addEventListener('input', () => {
    const valor = filtro.value.toLocaleLowerCase();
    document.querySelectorAll('[data-registro]').forEach(row => {
        row.hidden = !row.textContent.toLocaleLowerCase().includes(valor);
    });
});

// Esconde o vencimento quando é pagamento, para não confundir.
var tipo = document.getElementById('tipo');
var campo = document.getElementById('campo-vencimento');
function ajustar() { campo.style.display = tipo.value === 'compra' ? '' : 'none'; }
tipo.addEventListener('change', ajustar);
ajustar();

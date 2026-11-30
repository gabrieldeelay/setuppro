<?php
if (empty($_SESSION['orders_tools_csrf'])) { $_SESSION['orders_tools_csrf'] = bin2hex(random_bytes(32)); }
?>
<style>
.order-tools{display:flex;flex-wrap:wrap;align-items:center;gap:10px;padding:15px;margin:12px 0;background:#182235;border:1px solid #3b4961;border-radius:12px;color:#e2e8f0}.order-tools button,.receipt-action{padding:8px 12px;border:1px solid #596581;border-radius:8px;background:#26334d;color:#fff;cursor:pointer;font-size:12px}.order-tools button:disabled{opacity:.45;cursor:default}.order-tools .danger{background:#7f1d1d}.order-tools-status{flex-basis:100%;font-size:12px;color:#cbd5e1}.receipt-dialog{position:fixed;inset:0;z-index:1000;background:#000b;display:grid;place-items:center;padding:20px}.receipt-dialog[hidden]{display:none}.receipt-dialog section{max-width:650px;width:100%;background:#182235;color:#fff;border:1px solid #596581;border-radius:16px;padding:24px}.receipt-dialog textarea{display:block;width:100%;min-height:110px;margin:14px 0;background:#0f172a;color:#fff;border:1px solid #596581;border-radius:8px;padding:10px}.receipt-dialog p{margin:12px 0}.order-select{width:18px;height:18px;cursor:pointer;accent-color:#8b5cf6}
</style>
<div class="order-tools" id="order-tools">
  <strong id="order-selection-count" aria-live="polite">0 selecionados</strong>
  <button type="button" id="order-select-all">Selecionar todos os resultados</button>
  <button type="button" id="order-download" disabled>Baixar comprovantes (ZIP)</button>
  <button type="button" id="order-delete" class="danger" disabled>Excluir selecionados</button>
  <button type="button" id="order-clear" disabled>Cancelar seleção</button>
  <div class="order-tools-status" id="order-tools-status" role="status">Selecione pedidos individualmente ou todos os resultados dos filtros. Até 100 PDFs por ZIP.</div>
</div>
<div class="receipt-dialog" id="receipt-dialog" role="dialog" aria-modal="true" aria-labelledby="receipt-dialog-title" hidden>
 <section><h3 id="receipt-dialog-title">Declaração de entrega e destinação</h3>
 <p id="receipt-dialog-order"></p><p>Registre somente fatos que você pode confirmar. A declaração identificará o operador responsável; ela não será apresentada como assinatura do cliente.</p>
 <label for="receipt-purpose">Finalidade e destinação do valor</label><textarea id="receipt-purpose" maxlength="2000" placeholder="Descreva a operação, a entrega e a destinação do valor."></textarea>
 <label><input type="checkbox" id="receipt-confirm"> Confirmo que este pedido foi entregue e que o cliente recebeu e fez uso do valor, conforme a finalidade descrita.</label>
 <p id="receipt-declaration-status" role="status"></p>
 <button type="button" class="receipt-action" id="receipt-save">Registrar declaração</button> <button type="button" class="receipt-action" id="receipt-cancel">Cancelar</button>
 </section>
</div>
<script>
(function () {
 'use strict';
 const endpoint = _base_url_ + 'admin/orders/tools.php';
 const csrf = <?= json_encode($_SESSION['orders_tools_csrf']) ?>;
 const filters = new URLSearchParams(location.search); filters.delete('pg'); filters.delete('page');
 const storageKey = 'order-selection:' + location.host + ':' + filters.toString();
 let selected = new Set();
 try { selected = new Set(JSON.parse(sessionStorage.getItem(storageKey) || '[]').map(Number).filter(id => Number.isInteger(id) && id > 0)); } catch (_) {}
 let busy = false; let declarationId = 0; let previousFocus;
 const status = document.getElementById('order-tools-status');
 const tableCard = document.querySelector('.orders-table-card');
 if (tableCard) tableCard.before(document.getElementById('order-tools'));
 const dialog = document.getElementById('receipt-dialog');
 const boxes = () => Array.from(document.querySelectorAll('.order-select-row'));
 function update() {
   boxes().forEach(box => { box.checked = selected.has(Number(box.value)); box.disabled = busy; });
   const header = document.getElementById('order-select-page');
   if (header) { const checked = boxes().filter(box => box.checked).length; header.checked = checked > 0 && checked === boxes().length; header.indeterminate = checked > 0 && checked < boxes().length; header.disabled = busy; }
   document.getElementById('order-selection-count').textContent = selected.size + ' selecionados';
   ['order-download','order-delete','order-clear'].forEach(id => { document.getElementById(id).disabled = busy || !selected.size; });
   document.getElementById('order-select-all').disabled = busy;
   try { sessionStorage.setItem(storageKey, JSON.stringify(Array.from(selected))); } catch (_) {}
 }
 function form(action, ids) { const data = new FormData(); data.set('action', action); data.set('csrf', csrf); ids.forEach(id => data.append('ids[]', String(id))); return data; }
 async function json(response) { const result = await response.json(); if (!response.ok || !result.ok) throw new Error(result.message || 'Não foi possível concluir.'); return result; }
 async function download(data) {
   busy = true; status.textContent = 'Gerando arquivo. Aguarde...'; update();
   try { const response = await fetch(endpoint, {method:'POST',credentials:'same-origin',body:data}); if (!response.ok || (response.headers.get('Content-Type') || '').includes('json')) { await json(response); throw new Error('Arquivo indisponível.'); }
     const blob = await response.blob(); const url = URL.createObjectURL(blob); const a = document.createElement('a'); a.href = url;
     a.download = (response.headers.get('Content-Disposition') || '').match(/filename="([^"]+)"/)?.[1] || 'comprovantes.zip'; document.body.appendChild(a); a.click(); a.remove(); setTimeout(() => URL.revokeObjectURL(url), 60000); status.textContent = 'Arquivo gerado e download iniciado.';
   } catch (error) { status.textContent = error.message || 'Falha no download.'; } finally { busy = false; update(); }
 }
 boxes().forEach(box => box.addEventListener('change', () => { if (box.checked) selected.add(Number(box.value)); else selected.delete(Number(box.value)); update(); }));
 document.getElementById('order-select-page')?.addEventListener('change', event => { boxes().forEach(box => { if (event.target.checked) selected.add(Number(box.value)); else selected.delete(Number(box.value)); }); update(); });
 document.getElementById('order-clear').onclick = () => { selected.clear(); status.textContent = 'Seleção cancelada.'; update(); };
 document.getElementById('order-select-all').onclick = async () => { busy = true; update(); try { const params = new URLSearchParams(filters); params.set('action','select'); const result = await json(await fetch(endpoint + '?' + params, {credentials:'same-origin',cache:'no-store'})); selected = new Set(result.ids); status.textContent = 'Todos os ' + selected.size + ' pedidos dos filtros foram selecionados, incluindo outras páginas.'; } catch(error) { status.textContent = error.message; } finally { busy = false; update(); } };
 document.getElementById('order-download').onclick = () => { if (selected.size > 100) { status.textContent = 'O ZIP aceita até 100 comprovantes por vez. Reduza a seleção ou restrinja os filtros.'; return; } download(form('zip', Array.from(selected))); };
 document.getElementById('order-delete').onclick = async () => {
   if (!confirm('Excluir definitivamente os ' + selected.size + ' pedidos selecionados, incluindo pedidos de outras páginas? Os totais das campanhas serão ajustados. Esta ação não estorna pagamentos.')) return;
   busy = true; update(); status.textContent = 'Excluindo pedidos...';
   try { const result = await json(await fetch(endpoint,{method:'POST',credentials:'same-origin',body:form('delete',Array.from(selected))})); selected.clear(); update(); alert(result.count + ' pedidos excluídos.'); location.reload(); } catch(error) { status.textContent = error.message; } finally { busy = false; update(); }
 };
 document.querySelectorAll('.order-receipt-download').forEach(button => button.addEventListener('click', () => download(form('pdf',[Number(button.dataset.id)]))));
 const closeDialog = () => { dialog.hidden = true; previousFocus?.focus(); };
 document.querySelectorAll('.order-receipt-declare').forEach(button => button.addEventListener('click', () => { declarationId = Number(button.dataset.id); previousFocus = button; document.getElementById('receipt-dialog-order').textContent = 'Pedido #' + declarationId; document.getElementById('receipt-purpose').value = ''; document.getElementById('receipt-confirm').checked = false; document.getElementById('receipt-declaration-status').textContent = ''; dialog.hidden = false; document.getElementById('receipt-purpose').focus(); }));
 document.getElementById('receipt-cancel').onclick = closeDialog;
 dialog.addEventListener('keydown', event => { if (event.key === 'Escape') closeDialog(); if(event.key === 'Tab') { const focusable = Array.from(dialog.querySelectorAll('textarea,input,button')).filter(el => !el.disabled); const first=focusable[0],last=focusable[focusable.length-1]; if(event.shiftKey && document.activeElement === first){event.preventDefault();last.focus();} else if(!event.shiftKey && document.activeElement === last){event.preventDefault();first.focus();} } });
 document.getElementById('receipt-save').onclick = async function () {
   const data = form('declare',[declarationId]); data.set('purpose', document.getElementById('receipt-purpose').value); data.set('confirmed',document.getElementById('receipt-confirm').checked ? '1':'0'); this.disabled = true;
   try { await json(await fetch(endpoint,{method:'POST',credentials:'same-origin',body:data})); closeDialog(); status.textContent = 'Declaração registrada. Os próximos PDFs deste pedido incluirão esse registro.'; } catch(error) { document.getElementById('receipt-declaration-status').textContent = error.message; } finally { this.disabled = false; }
 };
 update();
})();
</script>

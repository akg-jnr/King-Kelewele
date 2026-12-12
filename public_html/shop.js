/* AI use: 0% AI-assisted, 100% independently coded.*/ 
document.querySelectorAll('form').forEach(form => form.addEventListener('submit',event=>{
 if(form.dataset.busy) event.preventDefault();
 form.dataset.busy='yes';
}));
window.addEventListener('pageshow',()=>document.querySelectorAll('form').forEach(f=>delete f.dataset.busy));

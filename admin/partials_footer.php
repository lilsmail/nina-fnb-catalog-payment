</main>
<script>
document.querySelectorAll('input[type="file"][data-preview-target]').forEach(function(input){
  input.addEventListener('change', function(){
    const img = document.querySelector(input.dataset.previewTarget);
    if(img && input.files && input.files[0]) img.src = URL.createObjectURL(input.files[0]);
  });
});
</script>
</body>
</html>

    </main>
    <footer>
        <p>&copy; <?= date('Y') ?> Gestion des inscriptions &middot; Projet de mi-semestre PHP / PDO</p>
    </footer>
    </div><!-- fin .contenu -->
</div><!-- fin .layout -->

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
// Avertissement avant toute suppression : on envoie le formulaire seulement si on confirme
function confirmerSuppression(form, texte) {
    if (typeof Swal === 'undefined') {          // SweetAlert non chargé (pas d'internet)
        if (confirm(texte + '\nCette action est importante, confirmer ?')) form.submit();
        return;
    }
    Swal.fire({
        title: 'Êtes-vous sûr ?',
        text: texte,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Oui, supprimer',
        cancelButtonText: 'Annuler'
    }).then(r => { if (r.isConfirmed) form.submit(); });
}

// Message de succès (étudiant enregistré, modifié...) : fenêtre qui disparaît toute seule
const flash = document.getElementById('message-flash');
if (flash && flash.dataset.type === 'succes' && typeof Swal !== 'undefined') {
    flash.style.display = 'none';
    Swal.fire({
        icon: 'success',
        title: flash.querySelector('span').textContent,
        confirmButtonColor: '#15803d',
        timer: 2800,
        timerProgressBar: true
    });
}
</script>
</body>
</html>

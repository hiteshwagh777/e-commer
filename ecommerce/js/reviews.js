// Product Reviews JavaScript

// Star rating input
document.querySelectorAll('.star-input label').forEach((star, index) => {
    star.addEventListener('click', function() {
        const rating = this.dataset.rating;
        document.getElementById('rating-input').value = rating;
        
        // Update visual state
        document.querySelectorAll('.star-input label').forEach((s, i) => {
            if (i < rating) {
                s.classList.add('active');
                s.innerHTML = '<i class="fas fa-star"></i>';
            } else {
                s.classList.remove('active');
                s.innerHTML = '<i class="far fa-star"></i>';
            }
        });
    });
    
    star.addEventListener('mouseenter', function() {
        const rating = this.dataset.rating;
        document.querySelectorAll('.star-input label').forEach((s, i) => {
            if (i < rating) {
                s.innerHTML = '<i class="fas fa-star"></i>';
            } else {
                s.innerHTML = '<i class="far fa-star"></i>';
            }
        });
    });
});

document.querySelector('.star-input')?.addEventListener('mouseleave', function() {
    const currentRating = document.getElementById('rating-input').value || 0;
    document.querySelectorAll('.star-input label').forEach((s, i) => {
        if (i < currentRating) {
            s.innerHTML = '<i class="fas fa-star"></i>';
        } else {
            s.innerHTML = '<i class="far fa-star"></i>';
        }
    });
});

// Image preview for review upload
document.getElementById('review-images')?.addEventListener('change', function(e) {
    const preview = document.getElementById('image-preview');
    preview.innerHTML = '';
    
    if (this.files) {
        Array.from(this.files).forEach(file => {
            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    preview.appendChild(img);
                };
                reader.readAsDataURL(file);
            }
        });
    }
});

// Submit review
document.getElementById('review-form')?.addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
    
    fetch('ajax/submit_review.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message);
            location.reload();
        } else {
            alert(data.message);
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred. Please try again.');
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    });
});

// Vote on review
function voteReview(reviewId, voteType, button) {
    const formData = new FormData();
    formData.append('review_id', reviewId);
    formData.append('vote_type', voteType);
    
    fetch('ajax/vote_review.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update counts
            const helpfulBtn = button.parentElement.querySelector('[data-vote="helpful"]');
            const notHelpfulBtn = button.parentElement.querySelector('[data-vote="not_helpful"]');
            
            helpfulBtn.querySelector('.count').textContent = data.helpful_count;
            notHelpfulBtn.querySelector('.count').textContent = data.not_helpful_count;
            
            // Update button states
            if (data.action === 'removed') {
                button.classList.remove('voted');
            } else {
                helpfulBtn.classList.remove('voted');
                notHelpfulBtn.classList.remove('voted');
                button.classList.add('voted');
            }
        } else {
            alert(data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred. Please try again.');
    });
}

// Attach vote handlers
document.querySelectorAll('.vote-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const reviewId = this.dataset.reviewId;
        const voteType = this.dataset.vote;
        voteReview(reviewId, voteType, this);
    });
});

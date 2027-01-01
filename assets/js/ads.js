// Ads Management System
const AdsSystem = {
    // Carousel functionality
    initCarousel(containerId) {
        const container = document.getElementById(containerId);
        if (!container) return;
        
        const carousel = container.querySelector('.carousel-inner');
        const slides = container.querySelectorAll('.carousel-item');
        const dots = container.querySelectorAll('.carousel-dot');
        let currentSlide = 0;
        let interval;
        
        if (slides.length === 0) return;
        
        function updateCarousel() {
            carousel.style.transform = `translateX(-${currentSlide * 100}%)`;
            dots.forEach((dot, index) => {
                dot.classList.toggle('active', index === currentSlide);
            });
        }
        
        function nextSlide() {
            currentSlide = (currentSlide + 1) % slides.length;
            updateCarousel();
        }
        
        function prevSlide() {
            currentSlide = (currentSlide - 1 + slides.length) % slides.length;
            updateCarousel();
        }
        
        function goToSlide(index) {
            currentSlide = index;
            updateCarousel();
            resetInterval();
        }
        
        function resetInterval() {
            clearInterval(interval);
            interval = setInterval(nextSlide, 4000);
        }
        
        // Add event listeners to controls
        const prevBtn = container.querySelector('.carousel-prev');
        const nextBtn = container.querySelector('.carousel-next');
        
        if (prevBtn) prevBtn.addEventListener('click', prevSlide);
        if (nextBtn) nextBtn.addEventListener('click', nextSlide);
        
        dots.forEach((dot, index) => {
            dot.addEventListener('click', () => goToSlide(index));
        });
        
        // Start auto-slide
        interval = setInterval(nextSlide, 4000);
        
        // Pause on hover/touch
        container.addEventListener('mouseenter', () => clearInterval(interval));
        container.addEventListener('mouseleave', resetInterval);
        container.addEventListener('touchstart', () => clearInterval(interval));
        container.addEventListener('touchend', resetInterval);
    },
    
    // Popup Ad Management
    initPopup() {
        // Check if popup was already shown in this session
        if (sessionStorage.getItem('popup_shown')) return;
        
        // Fetch popup ads
        fetch('includes/ajax.php?action=get_popup_ads&page=' + this.getCurrentPage())
            .then(response => response.json())
            .then(data => {
                if (data.success && data.ad) {
                    // Show popup after delay
                    setTimeout(() => {
                        this.showPopup(data.ad);
                    }, 4000); // 4 second delay
                }
            })
            .catch(error => {
                console.error('Error fetching popup ads:', error);
            });
    },
    
    showPopup(ad) {
        const e = v => String(v ?? '').replace(/[&<>"']/g, c => '&#' + c.charCodeAt(0) + ';');
        ad = { title: e(ad.title), link: e(ad.link), src: e(ad.src || 'assets/uploads/ads/' + ad.image) };
        // Create popup overlay
        const popupHTML = `
            <div id="adPopup" class="fixed inset-0 popup-overlay z-50 flex items-center justify-center p-4">
                <div class="bg-white rounded-2xl max-w-sm w-full shadow-2xl transform transition-all animate-fadeIn">
                    <!-- Close Button -->
                    <div class="flex justify-end p-2">
                        <button onclick="AdsSystem.closePopup()" class="p-2 hover:bg-gray-100 rounded-full transition">
                            <i class="fas fa-times text-gray-500 text-lg"></i>
                        </button>
                    </div>
                    
                    <!-- Ad Content -->
                    ${ad.link ? `<a href="${ad.link}">` : '<div>'}
                        <div class="px-4 pb-4">
                            ${ad.title ? `<h3 class="text-lg font-semibold text-gray-900 mb-2">${ad.title}</h3>` : ''}
                            <img src="${ad.src}" 
                                 alt="${ad.title || 'Advertisement'}"
                                 class="w-full rounded-xl object-cover"
                                 style="max-height: 300px;"
                                 onerror="this.style.display='none'">
                        </div>
                    ${ad.link ? '</a>' : '</div>'}
                    
                    <!-- CTA Button if link exists -->
                    ${ad.link ? `
                    <div class="px-4 pb-4">
                        <a href="${ad.link}" 
                           class="block w-full py-3 bg-primary text-white text-center rounded-xl font-medium hover:bg-orange-600 transition">
                            Learn More
                        </a>
                    </div>
                    ` : ''}
                </div>
            </div>
        `;
        
        // Add to DOM
        document.body.insertAdjacentHTML('beforeend', popupHTML);
        
        // Mark popup as shown
        sessionStorage.setItem('popup_shown', 'true');
        
        // Close on overlay click
        document.getElementById('adPopup').addEventListener('click', function(e) {
            if (e.target === this) {
                AdsSystem.closePopup();
            }
        });
    },
    
    closePopup() {
        const popup = document.getElementById('adPopup');
        if (popup) {
            popup.style.opacity = '0';
            popup.style.transition = 'opacity 0.3s ease';
            setTimeout(() => popup.remove(), 300);
        }
    },
    
    getCurrentPage() {
        const path = window.location.pathname;
        if (path.includes('product.php')) return 'product';
        if (path.includes('index.php') || path.endsWith('/')) return 'home';
        return 'all';
    },
    
    // Load carousel ads dynamically
    loadCarouselAds(containerId) {
        const container = document.getElementById(containerId);
        if (!container) return;
        
        fetch('includes/ajax.php?action=get_carousel_ads&page=' + this.getCurrentPage())
            .then(response => response.json())
            .then(data => {
                if (data.success && data.ads.length > 0) {
                    this.renderCarousel(container, data.ads);
                }
            })
            .catch(error => {
                console.error('Error loading carousel ads:', error);
            });
    },
    
    renderCarousel(container, ads) {
        const carouselInner = container.querySelector('.carousel-inner');
        const dotsContainer = container.querySelector('.carousel-dots');
        
        // Render slides
        carouselInner.innerHTML = ads.map((ad, index) => `
            <div class="carousel-item flex-shrink-0 w-full h-full relative">
                ${ad.link ? `<a href="${ad.link}">` : ''}
                    <img src="assets/uploads/ads/${ad.image}" 
                         alt="${ad.title || 'Advertisement'}"
                         class="w-full h-full object-cover"
                         onerror="this.style.display='none'">
                    ${ad.title ? `
                    <div class="absolute bottom-0 left-0 right-0 bg-gradient-to-t from-black/70 to-transparent p-4">
                        <h3 class="text-white font-semibold text-lg">${ad.title}</h3>
                    </div>
                    ` : ''}
                ${ad.link ? '</a>' : ''}
            </div>
        `).join('');
        
        // Render dots
        dotsContainer.innerHTML = ads.map((_, index) => `
            <div class="carousel-dot ${index === 0 ? 'active' : ''}" onclick="goToSlide(${index})"></div>
        `).join('');
        
        // Initialize carousel
        this.initCarousel(container.id);
    }
};

// Initialize ads on page load
document.addEventListener('DOMContentLoaded', function() {
    
    // Initialize popup
    AdsSystem.initPopup();
});
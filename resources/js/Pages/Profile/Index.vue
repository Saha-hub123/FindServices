<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { getAvatarUrl } from '@/utils/media';
import MarketplaceCard from '@/Components/MarketplaceCard.vue';
import ServiceCard from '@/Components/ServiceCard.vue';
import { Head, Link, router } from '@inertiajs/vue3'; // Tambahkan router
import { ref, watch } from 'vue';
import axios from 'axios';

// --- IMPORT KOMPONEN BREEZE ---
import Modal from '@/Components/Modal.vue';
import DangerButton from '@/Components/DangerButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

const props = defineProps({
    auth_user: Object,
    services: Object,
    reviews: Object,      // Review Saya
    givenReviews: Object, // [BARU] Ulasan Keluar
    stats: Object
});

const viewMode = ref('grid');
const activeTab = ref('services');
const reviewFilter = ref('received'); // [BARU] 'received' atau 'given'

const formatDate = (date) => {
    return new Date(date).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
};

// --- LOGIC KONFIRMASI HAPUS ---
const confirmingServiceDeletion = ref(false);
const serviceToDeleteId = ref(null);

const confirmServiceDeletion = (id) => {
    serviceToDeleteId.value = id;
    confirmingServiceDeletion.value = true;
};

const deleteService = () => {
    router.delete(route('services.destroy', serviceToDeleteId.value), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onFinish: () => serviceToDeleteId.value = null,
    });
};

const closeModal = () => {
    confirmingServiceDeletion.value = false;
    setTimeout(() => serviceToDeleteId.value = null, 300); // Delay clear ID agar animasi modal mulus
};

// --- 1. LOAD MORE SERVICES ---
const allServices = ref([...props.services.data]);
const nextServicesUrl = ref(props.services.next_page_url);
const isLoadingServices = ref(false);

const loadMoreServices = async () => {
    if (!nextServicesUrl.value || isLoadingServices.value) return;
    isLoadingServices.value = true;
    try {
        const res = await axios.get(nextServicesUrl.value);
        const newData = res.data.services.data;
        allServices.value = [...allServices.value, ...newData];
        nextServicesUrl.value = res.data.services.next_page_url;
    } catch (e) { console.error(e); } 
    finally { isLoadingServices.value = false; }
};

// --- 2. LOAD MORE RECEIVED REVIEWS ---
const allReviews = ref([...props.reviews.data]);
const nextReviewsUrl = ref(props.reviews.next_page_url);
const isLoadingReviews = ref(false);

const loadMoreReviews = async () => {
    if (!nextReviewsUrl.value || isLoadingReviews.value) return;
    isLoadingReviews.value = true;
    try {
        const res = await axios.get(nextReviewsUrl.value);
        const newData = res.data.reviews.data;
        allReviews.value = [...allReviews.value, ...newData];
        nextReviewsUrl.value = res.data.reviews.next_page_url;
    } catch (e) { console.error(e); } 
    finally { isLoadingReviews.value = false; }
};

// --- 3. LOAD MORE GIVEN REVIEWS ---
const allGivenReviews = ref([...props.givenReviews.data]);
const nextGivenReviewsUrl = ref(props.givenReviews.next_page_url);
const isLoadingGivenReviews = ref(false);

const loadMoreGivenReviews = async () => {
    if (!nextGivenReviewsUrl.value || isLoadingGivenReviews.value) return;
    isLoadingGivenReviews.value = true;
    try {
        const res = await axios.get(nextGivenReviewsUrl.value);
        const newData = res.data.givenReviews.data;
        allGivenReviews.value = [...allGivenReviews.value, ...newData];
        nextGivenReviewsUrl.value = res.data.givenReviews.next_page_url;
    } catch (e) { console.error(e); } 
    finally { isLoadingGivenReviews.value = false; }
};

// --- WATCHERS ---
// Untuk handle update data realtime (misal setelah delete service)
watch(() => props.services, (newVal) => {
    allServices.value = [...newVal.data];
    nextServicesUrl.value = newVal.next_page_url;
});
// ... tambahkan watcher untuk reviews jika perlu
watch(() => props.reviews, (newVal) => {
    allReviews.value = [...newVal.data];
    nextReviewsUrl.value = newVal.next_page_url;
});
watch(() => props.givenReviews, (newVal) => {
    allGivenReviews.value = [...newVal.data];
    nextGivenReviewsUrl.value = newVal.next_page_url;
});

// STATE UNTUK DROPDOWN (List View)
// Kita simpan ID service mana yang dropdown-nya sedang terbuka
const openDropdownId = ref(null);

const toggleDropdown = (id) => {
    if (openDropdownId.value === id) {
        openDropdownId.value = null; // Tutup jika diklik lagi
    } else {
        openDropdownId.value = id; // Buka yang baru
    }
};

// Tutup dropdown jika klik di luar (Opsional, untuk UX lebih bagus)
// Bisa ditambahkan event listener window click nanti jika perlu.

// ACTION TOGGLE STATUS
const toggleStatus = (service) => {
    router.patch(route('services.toggle-status', service.slug), {}, {
        preserveScroll: true,
        onSuccess: () => openDropdownId.value = null // Tutup dropdown setelah sukses
    });
};

// State untuk Lightbox
const isLightboxOpen = ref(false);
const lightboxImage = ref(''); // Variable khusus untuk menampung gambar di popup

// Fungsi Helper (Dibuat menerima parameter 'url')
const openLightbox = (url) => {
    console.log("URL Gambar:", url); // Debugging
    
    if (url) {
        lightboxImage.value = url; // Simpan URL ke state lightbox
        isLightboxOpen.value = true; // Buka popup
    } else {
        console.error("URL Gambar kosong/undefined");
    }
};

const closeLightbox = () => {
    isLightboxOpen.value = false;
    // Optional: lightboxImage.value = ''; 
};
</script>

<template>
    <Head title="Profil Saya" />

    <AuthenticatedLayout>
        <div class="bg-gray-50 min-h-screen py-8">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 lg:mb-0 mb-12">
                
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 md:p-8 mb-8">
                    <div class="flex flex-col md:flex-row items-center md:items-start gap-6 md:gap-10">
                        
                        <div class="shrink-0 relative group cursor-zoom-in" 
                            @click="openLightbox(getAvatarUrl(auth_user.avatar, auth_user.name, 150))">
                            
                            <div class="h-24 w-24 md:h-36 md:w-36 rounded-full overflow-hidden relative transition-all duration-300 ease-out
                                        ring-2 ring-gray-200 ring-offset-2 
                                        group-hover:ring-4 group-hover:ring-blue-100 group-hover:ring-offset-4 
                                        shadow-sm group-hover:shadow-xl">
                                
                                <img 
                                    :src="getAvatarUrl(auth_user.avatar, auth_user.name, 150)" 
                                    alt="Profile Photo" 
                                    class="h-full w-full rounded-full object-cover transition-transform duration-500 group-hover:scale-110"
                                >
                                
                                <div class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                                    <i class="fas fa-search-plus text-white text-xl drop-shadow-md transform scale-75 group-hover:scale-100 transition-transform duration-300"></i>
                                </div>
                            </div>
                        </div>

                        <div class="flex-1 text-center md:text-left w-full">
                            
                            <div class="flex items-center justify-center md:justify-start gap-3 mb-4">
                                <h1
                                    class="text-2xl lg:text-3xl font-light text-gray-800 truncate max-w-[200px] md:max-w-none">
                                    {{ auth_user.name }}
                                </h1>

                                <div class="flex items-center gap-2">

                                    <Link :href="route('profile.edit')"
                                        class="flex items-center justify-center bg-gray-100 hover:bg-gray-200 text-gray-800 border border-gray-300 rounded-md transition duration-200 p-1.5 md:px-3">

                                        <i class="fas fa-edit text-gray-800 text-sm md:mr-2"></i>

                                        <span class="font-semibold lg:text-sm text-xs ml-1">Edit</span>
                                        <span class="hidden md:inline font-semibold text-sm ml-1">Profil</span>
                                    </Link>

                                    <Link :href="route('profile.settings')"
                                        class="flex items-center justify-center bg-gray-100 hover:bg-gray-200 text-gray-800 border border-gray-300 rounded-md transition duration-200 p-1.5 w-8 h-8 md:w-auto md:h-auto"
                                        title="Pengaturan">
                                        <i class="fas fa-cog text-sm md:text-base"></i>
                                    </Link>

                                </div>
                            </div>

                            <div class="flex justify-center md:justify-start gap-8 mb-4 border-t border-b md:border-0 py-3 md:py-0 border-gray-100">
                                <div class="text-center md:text-left">
                                    <span class="font-bold text-gray-900 block md:inline text-lg md:text-base">{{ stats.services_count }}</span>
                                    <span class="text-gray-600 ml-1">Jasa</span>
                                </div>
                                <div class="text-center md:text-left">
                                    <span class="font-bold text-gray-900 block md:inline text-lg md:text-base">{{ stats.orders_completed }}</span>
                                    <span class="text-gray-600 ml-1">Pesanan Selesai</span>
                                </div>
                                <div class="text-center md:text-left">
                                    <span class="font-bold text-gray-900 block md:inline text-lg md:text-base">{{ parseFloat(stats.rating_avg).toFixed(1) }}</span>
                                    <span class="text-gray-600 ml-1">Rating</span>
                                    <span class="text-xs text-gray-400 block md:inline">({{ stats.total_reviews }} ulasan)</span>
                                </div>
                            </div>

                            <div class="text-sm text-gray-700 leading-relaxed max-w-lg mx-auto md:mx-0">
                                <p class="whitespace-pre-line mt-1">{{ auth_user.bio || 'Belum ada bio. Tulis sesuatu tentang keahlian Anda!' }}</p>
                                <p v-if="auth_user.address" class="text-gray-500 mt-2 flex items-center justify-center md:justify-start">
                                    <i class="fas fa-map-marker-alt mr-1.5 text-red-500"></i> {{ auth_user.address }}
                                </p>
                                <p v-if="auth_user.working_hours" class="text-emerald-700 font-medium mt-1.5 flex items-center justify-center md:justify-start">
                                    <i class="far fa-clock mr-1.5"></i> {{ auth_user.working_hours }}
                                </p>
                            </div>

                        </div>
                    </div>
                </div>

            <div class="border-t border-gray-300 mb-6 relative">
    
    <div class="flex justify-center gap-3 md:gap-12 px-2 md:px-12">
        
        <button @click="activeTab = 'services'" 
            class="py-3 md:py-4 flex items-center gap-1.5 md:gap-2 text-[10px] md:text-sm font-bold tracking-widest transition-colors duration-200" 
            :class="activeTab === 'services' ? 'border-t-2 border-black text-gray-800' : 'border-t-2 border-transparent text-gray-400 hover:text-gray-600'">
            <i class="fas fa-th"></i> ETALASE JASA
        </button>

        <button @click="activeTab = 'reviews'" 
            class="py-3 md:py-4 flex items-center gap-1.5 md:gap-2 text-[10px] md:text-sm font-bold tracking-widest transition-colors duration-200" 
            :class="activeTab === 'reviews' ? 'border-t-2 border-black text-gray-800' : 'border-t-2 border-transparent text-gray-400 hover:text-gray-600'">
            <i class="fas fa-star"></i> REVIEW
        </button>

        <Link :href="route('services.trash')" 
            class="text-gray-400 hover:text-red-600 transition py-3 md:py-4 flex items-center" 
            title="Lihat Sampah">
            <i class="fas fa-trash-alt text-xs md:text-lg"></i>
        </Link>
    </div>

    <div v-if="activeTab === 'services'" class="absolute right-0 top-1/2 -translate-y-1/2 pr-2 md:pr-4">
        <div class="bg-white border border-gray-300 rounded-lg p-0.5 md:p-1 flex space-x-1 shadow-sm">
            <button @click="viewMode = 'grid'" 
                class="rounded-md transition-all flex items-center justify-center p-1" 
                :class="viewMode === 'grid' ? 'bg-gray-200 text-black shadow-sm' : 'text-gray-400 hover:text-gray-600'">
                <i class="fas fa-th-large text-xs md:text-lg"></i>
            </button>
            <button @click="viewMode = 'list'" 
                class="rounded-md transition-all flex items-center justify-center p-1" 
                :class="viewMode === 'list' ? 'bg-gray-200 text-black shadow-sm' : 'text-gray-400 hover:text-gray-600'">
                <i class="fas fa-list text-xs md:text-lg"></i>
            </button>
        </div>
    </div>

    <div v-if="activeTab === 'reviews'" class="absolute right-0 top-1/2 -translate-y-1/2 pr-2 md:pr-4">
        <div class="bg-white border border-gray-300 rounded-lg p-0.5 md:p-1 flex space-x-1 shadow-sm">
            <button @click="reviewFilter = 'received'" 
            title="Ulasan Masuk (Diterima)"
            class="rounded-md transition-all flex items-center justify-center p-1.5 md:p-1.5 w-8 md:w-auto" 
            :class="reviewFilter === 'received' ? 'bg-gray-800 text-white shadow-sm' : 'text-gray-400 hover:text-gray-600'">
            <i class="fas fa-inbox text-xs md:text-sm"></i>
        </button>

        <button @click="reviewFilter = 'given'" 
            title="Ulasan Keluar (Diberikan)"
            class="rounded-md transition-all flex items-center justify-center p-1.5 md:p-1.5 w-8 md:w-auto" 
            :class="reviewFilter === 'given' ? 'bg-gray-800 text-white shadow-sm' : 'text-gray-400 hover:text-gray-600'">
            <i class="fas fa-paper-plane text-xs md:text-sm"></i>
        </button>
        </div>
    </div>

</div>
                

                <div class="mt-4">
                    <div v-if="activeTab === 'services'" class="animate-fade-in mt-4">
                        <div v-if="allServices.length > 0">
                            
                            <div v-if="viewMode === 'grid'" class="grid grid-cols-2 md:grid-cols-3 gap-3 md:gap-4 animate-fade-in">
                    
                                <Link :href="route('services.create')" class="group relative bg-gray-50 border-2 border-dashed border-gray-300 rounded-xl hover:border-blue-500 hover:bg-blue-50 transition-all duration-200 flex flex-col items-center justify-center min-h-[260px] cursor-pointer">
                                    <div class="h-14 w-14 bg-white rounded-full shadow-sm border border-gray-200 flex items-center justify-center mb-3 group-hover:scale-110 group-hover:shadow-md transition-all">
                                        <i class="fas fa-plus text-2xl text-gray-400 group-hover:text-blue-600"></i>
                                    </div>
                                    <span class="text-sm font-bold text-gray-500 group-hover:text-blue-700">Tambah Jasa Baru</span>
                                    <span class="text-xs text-gray-400 mt-1 group-hover:text-blue-600/70">Mulai berjualan</span>
                                </Link>

                                <div v-for="service in allServices" :key="service.id" class="relative group h-full">
    
                                    <div class="h-full transition duration-300" :class="service.status === 'inactive' ? 'grayscale opacity-75' : ''">
                                        <MarketplaceCard :service="service" />
                                    </div>

                                    <div v-if="service.status === 'inactive'" class="absolute top-3 right-3 bg-gray-800 text-white text-[10px] font-bold px-2 py-1 rounded shadow-md z-10">
                                        JASA DITUTUP
                                    </div>
                                    
                                    <div class="absolute inset-0 bg-black/60 rounded-xl opacity-0 group-hover:opacity-100 transition flex flex-col items-center justify-center gap-3 z-30 backdrop-blur-sm">
                                        
                                        <Link :href="route('service.show', service.slug)" class="bg-blue-500 text-white px-6 py-2 rounded-full font-bold text-sm hover:bg-blue-600 transition w-32 text-center shadow-lg">
                                            <i class="fas fa-external-link-alt mr-1"></i> Lihat
                                        </Link>

                                        <Link :href="route('services.edit', service.slug)" class="bg-yellow-400 text-yellow-900 px-6 py-2 rounded-full font-bold text-sm hover:bg-yellow-300 transition w-32 text-center shadow-lg">
                                            <i class="fas fa-edit mr-1"></i> Edit
                                        </Link>

                                        <button @click="toggleStatus(service)" 
                                            class="px-6 py-2 rounded-full font-bold text-sm transition w-32 text-center shadow-lg flex items-center justify-center gap-2"
                                            :class="service.status === 'active' ? 'bg-gray-600 text-white hover:bg-gray-700' : 'bg-green-500 text-white hover:bg-green-600'">
                                            <i class="fas" :class="service.status === 'active' ? 'fa-ban' : 'fa-door-open'"></i>
                                            {{ service.status === 'active' ? 'Tutup' : 'Buka' }}
                                        </button>

                                        <button @click="confirmServiceDeletion(service)" class="bg-red-500 text-white px-6 py-2 rounded-full font-bold text-sm hover:bg-red-600 transition w-32 shadow-lg">
                                            <i class="fas fa-trash-alt mr-1"></i> Hapus
                                        </button>
                                    </div>
                                </div>

                            </div>

                            <div v-else class="flex flex-col space-y-3 max-w-2xl mx-auto animate-fade-in">
                                <div class="bg-white p-4 rounded-lg shadow-sm border border-gray-200 mb-3 flex items-center space-x-4">
                                    <div class="h-10 w-10 rounded-full bg-gray-200 flex-shrink-0 overflow-hidden">
                                        <img :src="getAvatarUrl($page.props.auth.user.avatar, $page.props.auth.user.name)" alt="Me" class="h-full w-full object-cover">
                                    </div>
                                    <Link :href="route('services.create')" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-500 py-2.5 px-4 rounded-full text-left cursor-pointer transition">
                                        Tawarkan jasa barumu di sini, {{ $page.props.auth.user.name }}?
                                    </Link>
                                </div>
                                
                                <div v-for="service in allServices" :key="'list-' + service.id" class="relative group">
    
                                    <div class="transition duration-300">
                                        <ServiceCard :service="service" />
                                    </div>
                                </div>
                            </div>
                            <div v-if="nextServicesUrl" class="mt-8 flex justify-center">
                                <button 
                                    @click="loadMoreServices" 
                                    :disabled="isLoadingServices"
                                    class="px-6 py-2 bg-white border border-gray-300 text-gray-700 rounded-full font-bold shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500 disabled:opacity-70 transition-all flex items-center gap-2 text-sm"
                                >
                                    <span v-if="isLoadingServices"><i class="fas fa-spinner fa-spin"></i> Memuat...</span>
                                    <span v-else>Muat Jasa Lainnya <i class="fas fa-chevron-down ml-1"></i></span>
                                </button>
                            </div>

                        </div>

                        <div v-else class="flex flex-col items-center justify-center py-12 bg-white rounded-lg border border-dashed border-gray-300">
                            <div class="h-16 w-16 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                                <i class="fas fa-camera text-2xl text-gray-400"></i>
                            </div>
                            <h3 class="text-lg font-bold text-gray-900">Belum ada Jasa</h3>
                            <p class="text-gray-500 mb-6 text-sm text-center">Mulai tawarkan keahlian Anda sekarang.</p>
                            <Link :href="route('services.create')" class="text-blue-500 font-bold hover:underline">
                                + Buat Jasa Pertama
                            </Link>
                        </div>
                    </div>

                    <div v-if="activeTab === 'reviews'" class="mt-4 animate-fade-in space-y-4">

                        <div v-if="reviewFilter === 'received'">
                            <div v-if="allReviews.length > 0" class="space-y-4">
                                <div v-for="review in allReviews" :key="review.id" class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm">
                                    
                                    <div class="flex justify-between items-start mb-3">
                                        <div class="flex items-center gap-3">
                                            <Link :href="route('profile.show', review.user.hash_id)" class="flex items-center gap-3 group">
                                                <img :src="getAvatarUrl(review.user.avatar, review.user.name)" class="h-10 w-10 rounded-full object-cover border border-gray-100 group-hover:opacity-80 transition">
                                                <div>
                                                    <p class="text-sm font-bold text-gray-800 group-hover:text-blue-600 group-hover:underline transition">{{ review.user.name }}</p>
                                                    <p class="text-[10px] text-gray-400">{{ formatDate(review.created_at) }}</p>
                                                </div>
                                            </Link>
                                        </div>

                                        <div v-if="$page.props.auth.user && review.user_id === $page.props.auth.user.id">
                                            <Link :href="route('bookings.show', review.booking_id)" 
                                                class="text-xs font-bold text-blue-600 hover:text-blue-800 hover:bg-blue-50 px-3 py-1.5 rounded-lg transition flex items-center gap-1">
                                                <i class="fas fa-pencil-alt"></i> Edit
                                            </Link>
                                        </div>
                                    </div>

                                    <div class="flex text-yellow-400 text-xs mb-2">
                                        <i v-for="n in 5" :key="n" class="fas fa-star" :class="n <= review.rating ? 'text-yellow-400' : 'text-gray-200'"></i>
                                    </div>

                                    <p class="text-gray-700 text-sm leading-relaxed mb-3 pl-1">"{{ review.review }}"</p>

                                    <div v-if="review.images && review.images.length > 0" class="flex flex-wrap gap-2 mb-3 pl-1">
                                        <div v-for="(img, idx) in review.images" :key="idx" class="relative group cursor-pointer">
                                            <img :src="'/storage/' + img" 
                                                class="h-16 w-16 object-cover rounded-lg border border-gray-200 hover:scale-105 transition shadow-sm"
                                                @click="openLightbox('/storage/' + img)"
                                                title="Lihat foto penuh">
                                        </div>
                                    </div>

                                    <div v-if="review.provider_reply" class="mb-3 ml-3 pl-3 border-l-2 border-blue-400 bg-blue-50/50 rounded-r-lg p-2.5">
                                        <div class="flex items-center justify-between gap-2 mb-0.5">
                                            <span class="text-xs font-bold text-blue-800">
                                                <i class="fas fa-reply fa-flip-horizontal mr-1"></i> Balasan Anda
                                            </span>
                                            <span v-if="review.provider_replied_at" class="text-[10px] text-gray-400">
                                                {{ formatDate(review.provider_replied_at) }}
                                            </span>
                                        </div>
                                        <p class="text-xs text-gray-700 leading-relaxed">{{ review.provider_reply }}</p>
                                    </div>

                                    <div class="bg-gray-50 p-2.5 rounded-lg flex items-center gap-3 border border-gray-100">
                                        <img v-if="review.service.galleries && review.service.galleries[0]" :src="'/storage/' + review.service.galleries[0].image" class="h-8 w-8 rounded object-cover">
                                        <Link :href="route('service.show', review.service.slug)" class="text-xs font-bold text-gray-600 hover:text-blue-600 truncate hover:underline flex-1">
                                            <span class="font-normal text-gray-400 mr-1">Jasa Saya:</span> {{ review.service.title }}
                                        </Link>
                                    </div>
                                </div>

                                <div v-if="nextReviewsUrl" class="mt-8 flex justify-center">
                                    <button @click="loadMoreReviews" :disabled="isLoadingReviews" class="px-6 py-2 bg-white border border-gray-300 text-gray-700 rounded-full font-bold shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500 disabled:opacity-70 transition-all flex items-center gap-2 text-sm">
                                        <span v-if="isLoadingReviews"><i class="fas fa-spinner fa-spin"></i> Memuat...</span>
                                        <span v-else>Muat Ulasan Lainnya <i class="fas fa-chevron-down ml-1"></i></span>
                                    </button>
                                </div>
                            </div>

                            <div v-else class="text-center py-12 bg-white rounded-xl border border-dashed border-gray-300">
                                <i class="fas fa-inbox text-4xl text-gray-300 mb-3"></i>
                                <p class="text-gray-500">Belum ada ulasan masuk.</p>
                            </div>
                        </div>

                        <div v-else-if="reviewFilter === 'given'">
                            <div v-if="allGivenReviews.length > 0" class="space-y-4">
                                <div v-for="review in allGivenReviews" :key="'given-'+review.id" class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm opacity-90 hover:opacity-100 transition group/card">
                                    
                                    <div class="flex justify-between items-start mb-3">
                                        <div class="flex items-center gap-3">
                                            <Link :href="route('profile.show', review.service.user.hash_id)" class="flex items-center gap-3 group">
                                                <img :src="getAvatarUrl(review.service.user.avatar, review.service.user.name)" class="h-10 w-10 rounded-full object-cover border border-gray-100 group-hover:opacity-80 transition">
                                                <div>
                                                    <p class="text-sm font-bold text-gray-800 group-hover:text-blue-600 group-hover:underline transition">
                                                        <span class="font-normal text-gray-400 text-xs block">Untuk:</span>
                                                        {{ review.service.user.name }}
                                                    </p>
                                                    <p class="text-[10px] text-gray-400">{{ formatDate(review.created_at) }}</p>
                                                </div>
                                            </Link>
                                        </div>

                                        <div v-if="$page.props.auth.user && review.user_id === $page.props.auth.user.id">
                                            <Link :href="route('bookings.show', review.booking.hash_id)" 
                                                class="text-xs font-bold text-blue-600 hover:text-blue-800 hover:bg-blue-50 px-3 py-1.5 rounded-lg transition flex items-center gap-1 border border-transparent hover:border-blue-100">
                                                <i class="fas fa-pencil-alt"></i> Edit Ulasan
                                            </Link>
                                        </div>
                                    </div>

                                    <div class="flex text-yellow-400 text-xs mb-2">
                                        <i v-for="n in 5" :key="n" class="fas fa-star" :class="n <= review.rating ? 'text-yellow-400' : 'text-gray-200'"></i>
                                    </div>

                                    <p class="text-gray-700 text-sm leading-relaxed mb-3 pl-1 italic">"{{ review.review }}"</p>

                                    <div v-if="review.images && review.images.length > 0" class="flex flex-wrap gap-2 mb-3 pl-1">
                                        <div v-for="(img, idx) in review.images" :key="idx" class="relative group cursor-pointer">
                                            <img :src="'/storage/' + img" 
                                                class="h-16 w-16 object-cover rounded-lg border border-gray-200 hover:scale-105 transition shadow-sm"
                                                @click="openLightbox('/storage/' + img)"
                                                title="Lihat foto penuh">
                                        </div>
                                    </div>

                                    <div v-if="review.provider_reply" class="mb-3 ml-3 pl-3 border-l-2 border-blue-400 bg-blue-50/50 rounded-r-lg p-2.5">
                                        <div class="flex items-center justify-between gap-2 mb-0.5">
                                            <span class="text-xs font-bold text-blue-800">
                                                <i class="fas fa-reply fa-flip-horizontal mr-1"></i> Balasan {{ review.service.user.name }}
                                            </span>
                                            <span v-if="review.provider_replied_at" class="text-[10px] text-gray-400">
                                                {{ formatDate(review.provider_replied_at) }}
                                            </span>
                                        </div>
                                        <p class="text-xs text-gray-700 leading-relaxed">{{ review.provider_reply }}</p>
                                    </div>

                                    <div class="bg-blue-50 p-2.5 rounded-lg flex items-center gap-3 border border-blue-100">
                                        <img v-if="review.service.galleries && review.service.galleries[0]" :src="'/storage/' + review.service.galleries[0].image" class="h-8 w-8 rounded object-cover">
                                        <Link :href="route('service.show', review.service.slug)" class="text-xs font-bold text-blue-800 hover:text-blue-600 truncate hover:underline flex-1">
                                            <span class="font-normal text-blue-400 mr-1">Jasa:</span> {{ review.service.title }}
                                        </Link>
                                    </div>
                                </div>

                                <div v-if="nextGivenReviewsUrl" class="mt-8 flex justify-center">
                                    <button @click="loadMoreGivenReviews" :disabled="isLoadingGivenReviews" class="px-6 py-2 bg-white border border-gray-300 text-gray-700 rounded-full font-bold shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500 disabled:opacity-70 transition-all flex items-center gap-2 text-sm">
                                        <span v-if="isLoadingGivenReviews"><i class="fas fa-spinner fa-spin"></i> Memuat...</span>
                                        <span v-else>Muat Ulasan Keluar Lainnya <i class="fas fa-chevron-down ml-1"></i></span>
                                    </button>
                                </div>
                            </div>

                            <div v-else class="text-center py-12 bg-white rounded-xl border border-dashed border-gray-300">
                                <i class="fas fa-paper-plane text-4xl text-gray-300 mb-3"></i>
                                <p class="text-gray-500">Anda belum pernah memberikan ulasan.</p>
                            </div>
                        </div>

                    </div>

                </div>

            </div>
        </div>
        <Modal :show="confirmingServiceDeletion" @close="closeModal">
            <div class="p-6">
                <h2 class="text-lg font-medium text-gray-900">
                    Apakah Anda yakin ingin menghapus jasa ini?
                </h2>

                <p class="mt-1 text-sm text-gray-600">
                    Jasa yang dihapus tidak akan tampil lagi di etalase, namun riwayat transaksi yang sudah terjadi akan tetap tersimpan aman.
                </p>

                <div class="mt-6 flex justify-end">
                    <SecondaryButton @click="closeModal">
                        Batal
                    </SecondaryButton>

                    <DangerButton
                        class="ml-3"
                        @click="deleteService"
                    >
                        Hapus Jasa
                    </DangerButton>
                </div>
            </div>
        </Modal>
        <Teleport to="body">
            <div v-if="isLightboxOpen"
                class="fixed inset-0 z-[9999] flex items-center justify-center bg-black/90 backdrop-blur-sm transition-opacity duration-300 animate-fade-in"
                @click="closeLightbox">

                <button @click="closeLightbox"
                    class="absolute top-5 right-5 text-white/70 hover:text-white transition p-2 z-[10000]">
                    <i class="fas fa-times text-3xl"></i>
                </button>

                <img v-if="lightboxImage" :src="lightboxImage"
                    class="max-h-[90vh] max-w-[90vw] object-contain rounded-lg shadow-2xl animate-zoom-in select-none"
                    @click.stop>
            </div>
        </Teleport>

    </AuthenticatedLayout>
</template>

<style scoped>
/* Animasi halus saat switch tab */
.animate-fade-in {
    animation: fadeIn 0.3s ease-in-out;
}
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>
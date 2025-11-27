import { defineStore } from 'pinia'
import { ref } from 'vue'

export const useAppStore = defineStore('app', () => {
    const apiUrl = ref(localStorage.getItem('apiUrl') || '')

    function setApiUrl(url) {
        apiUrl.value = url
        localStorage.setItem('apiUrl', url)
    }

    return { apiUrl, setApiUrl }
})

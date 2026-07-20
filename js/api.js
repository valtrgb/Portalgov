
// api.js - Funções para comunicação com o backend

const API = {
    baseUrl: '',
    
    // Configurar URL base
    setBaseUrl(url) {
        this.baseUrl = url;
    },
    
    // Buscar notícias
    async getNoticias(params = {}) {
        const query = new URLSearchParams(params).toString();
        const response = await fetch(`${this.baseUrl}/api/noticias.php?${query}`);
        return await response.json();
    },
    
    // Buscar notícia por ID
    async getNoticia(id) {
        const response = await fetch(`${this.baseUrl}/api/noticia.php?id=${id}`);
        return await response.json();
    },
    
    // Buscar documentos
    async getDocumentos(params = {}) {
        const query = new URLSearchParams(params).toString();
        const response = await fetch(`${this.baseUrl}/api/documentos.php?${query}`);
        return await response.json();
    },
    
    // Registrar download
    async registrarDownload(id) {
        const response = await fetch(`${this.baseUrl}/api/download.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ id })
        });
        return await response.json();
    },
    
    // Enviar formulário de contacto
    async enviarContacto(data) {
        const response = await fetch(`${this.baseUrl}/api/contacto.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        });
        return await response.json();
    },
    
    // Subscribir newsletter
    async subscribirNewsletter(email) {
        const response = await fetch(`${this.baseUrl}/api/newsletter.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ email })
        });
        return await response.json();
    },
    
    // Upload de arquivo (admin)
    async uploadArquivo(file, tipo) {
        const formData = new FormData();
        formData.append('arquivo', file);
        formData.append('tipo', tipo);
        
        const response = await fetch(`${this.baseUrl}/api/upload.php`, {
            method: 'POST',
            body: formData
        });
        return await response.json();
    },
    
    // Login admin
    async login(username, password) {
        const response = await fetch(`${this.baseUrl}/admin/api/login.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ username, password })
        });
        return await response.json();
    },
    
    // Verificar sessão
    async verificarSessao() {
        const response = await fetch(`${this.baseUrl}/admin/api/sessao.php`);
        return await response.json();
    }
};

// Configurar URL base automaticamente
API.setBaseUrl(window.location.origin);

// Exportar para uso global
window.API = API;
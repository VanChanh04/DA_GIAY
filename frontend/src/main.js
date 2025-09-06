// import { createApp } from 'vue'
// import { createPinia } from 'pinia'
// import App from './App.vue' 
// import router from './router/index.js'

// import '../node_modules/bootstrap/dist/css/bootstrap-grid.min.css'
// import '../node_modules/bootstrap/dist/css/bootstrap-utilities.min.css'
// import '@fortawesome/fontawesome-free/css/all.min.css'

// import Chart from 'chart.js/auto'
// window.Chart = Chart

// const pinia = createPinia()
// const app = createApp(App)

// app.config.compilerOptions.isCustomElement = (tag) => {
//   return tag === 'ion-icon'
// }

// app.use(pinia)  
// app.use(router)
// app.mount('#app')

import { createApp } from 'vue'
import { createPinia } from 'pinia'
import App from './App.vue' 
import router from './router/index.js'

import '../node_modules/bootstrap/dist/css/bootstrap-grid.min.css'
import '../node_modules/bootstrap/dist/css/bootstrap-utilities.min.css'
import '@fortawesome/fontawesome-free/css/all.min.css'

// Import Chart.js
import Chart from 'chart.js/auto'

// Đảm bảo Chart có thể access được
window.Chart = Chart

const pinia = createPinia()
const app = createApp(App)

app.use(pinia)  
app.use(router)
app.mount('#app')
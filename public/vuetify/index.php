<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Vuetify CDN App</title>

  <meta name="viewport" content="width=device-width, initial-scale=1" />

  <link href="https://cdn.jsdelivr.net/npm/@mdi/font@6.9.96/css/materialdesignicons.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/vuetify@3.7.2/dist/vuetify.min.css" rel="stylesheet">

  <script src="https://cdn.jsdelivr.net/npm/vue@3.4.21/dist/vue.global.prod.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/vuetify@3.7.2/dist/vuetify.min.js"></script>
  <script src="https://unpkg.com/vue-router@4"></script>


  <style>
    body { margin: 0; }
  </style>
</head>

<body>

<div id="app">
  <v-app>

    <!-- TOP BAR -->
    <v-app-bar color="primary" dark>
      <v-app-bar-nav-icon @click="drawer = !drawer"></v-app-bar-nav-icon>
      <v-app-bar-title>Vuetify CDN App</v-app-bar-title>
    </v-app-bar>

    <!-- SIDEBAR -->
    <v-navigation-drawer v-model="drawer" app>
      <v-list>
        <v-list-item title="Home"     to="/"         tag="router-link"></v-list-item>
        <v-list-item title="About"    to="/about"    tag="router-link"></v-list-item>
        <v-list-item title="Products" to="/products" tag="router-link"></v-list-item>
      </v-list>
    </v-navigation-drawer>

    <!-- MAIN CONTENT -->
    <v-main>
      <v-container>
        <router-view></router-view>
      </v-container>
    </v-main>

  </v-app>
</div>

<script>
(async () => {

  // === Utility function to load HTML files ===
  async function loadPage(file) {
    const res = await fetch(file);
    return await res.text();
  }

  // Page components loaded from external files
  const Home = {
    template: await loadPage('pages/home.php')
  };

  const About = {
    template: await loadPage('pages/about.php')
  };

  const Products = {
    template: await loadPage('pages/products.php')
  };

  // Router setup
  const routes = [
    { path: '/', component: Home },
    { path: '/about', component: About },
    { path: '/products', component: Products },
  ];

  const router = VueRouter.createRouter({
    history: VueRouter.createWebHashHistory(),
    routes,
  });

  // Vue + Vuetify app
  const { createApp } = Vue;
  const { createVuetify } = Vuetify;

 
  createApp({
    data() {
      return { drawer: false };
    },
  })
  .use(router)
  .use(createVuetify({
    icons: { defaultSet: 'mdi' }
  }))
  .mount('#app');

})(); // <-- async IIFE executes immediately


</script>


</body>
</html>

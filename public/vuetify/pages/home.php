<h1>Home Page</h1>
<p>Welcome to the home page!</p>
<hr/>
Haaaaaaaaaa
<hr/>

<div id="app">
    <v-btn
      color="success"
      @click="handleClick"
      class="mt-4"
    >
      {{ buttonText }}
    </v-btn>
    
    <p class="mt-4">{{ message }}</p>
  </div>

<script>
    const { createApp, ref } = Vue;
    const { createVuetify } = Vuetify;

    // 1. Initialize Vuetify
    const vuetify = createVuetify();

    // 2. Define your application logic
    const App = {
      // Composition API style setup for CDN
      setup() {
        // Reactive state variables
        const message = ref('Waiting for a click...');
        const buttonText = ref('Click to change text');

        // The method to execute on click
        const handleClick = () => {
          console.log('Button Clicked!');
          message.value = 'Button was successfully clicked!';
          buttonText.value = 'Clicked!';
        };

        // Return the state and methods to be available in the template
        return {
          message,
          buttonText,
          handleClick,
        };
      }
    };

    // 3. Create and mount the application
    createApp(App)
      .use(vuetify)
      .mount('#app');
  </script>
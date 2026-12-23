const { createApp } = Vue;
const { createVuetify } = Vuetify;

createApp({
  data() {
    return {
      drawer: false
    };
  }
}).use(createVuetify()).mount('#app');

/*
createApp({
  data() {
    return {
      item_code: "",
      item_name: ""
    };
  },

  methods: {
    saveItem() {
        const params = {
            item_code: this.item_code,
            item_name: this.item_name,
        };

        axios.get("http://192.168.137.99:8083/test/store_item", {
            params: params
        })
        .then(res => {
            alert("Item saved using GET!");
            console.log(res.data);
        })
        .catch(err => {
            console.error("Error:", err);
            alert("Failed: " + err);
        });
    }

  }

})
.use(createVuetify())
.mount("#app");
*/

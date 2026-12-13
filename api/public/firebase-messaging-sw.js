importScripts('https://www.gstatic.com/firebasejs/7.14.6/firebase-app.js');
importScripts('https://www.gstatic.com/firebasejs/7.14.6/firebase-messaging.js');

var firebaseConfig = {
    apiKey: "AIzaSyD1LRcayoFm3Ks3rVikJA4BihMxWH3T6vs",
    authDomain: "sharj-master.firebaseapp.com",
    projectId: "sharj-master",
    storageBucket: "sharj-master.appspot.com",
    messagingSenderId: "191952719645",
    appId: "1:191952719645:web:05ccb89f2d8bf12b4edbf4",
    measurementId: "G-MS0812CX14"
};

firebase.initializeApp(firebaseConfig);
const messaging=firebase.messaging();

messaging.setBackgroundMessageHandler(function (payload) {
    console.log(payload);
    const notification=JSON.parse(payload);
    const notificationOption={
        body:notification.body,
        icon:notification.icon
    };
    return self.registration.showNotification(payload.notification.title,notificationOption);
});
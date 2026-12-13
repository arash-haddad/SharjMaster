let Cookie = {   

    set: function (name, value, days) {
        let expires = "";

        if (days) {
            let date = new Date();
            date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
            expires = "; expires=" + date.toGMTString();
        }

        document.cookie = name + "=" + value + expires + "; path=/";
    },

    get: function (name) {
        let nameEQ = name + "=";
        let ca = document.cookie.split(";");

        for (let i = 0; i < ca.length; i++) {
            let c = ca[i];
            while (c.charAt(0) == " ") c = c.substring(1, c.length);
            if (c.indexOf(nameEQ) == 0) return c.substring(nameEQ.length, c.length);
        }

        return null;
    },

    remove: function (name) {
        Cookie.set(name, "", -1);
    }
};

// init menu collapse on load 
$(function () {
    // hide expense and chart menu
    $('.side-menu a[href$="/expenses"], .side-menu a[href$="/charts"]').closest('li').hide();
    // read config from cookie or api
    let config = Cookie.get('config');
    if (config) {
        config = JSON.parse(config);
        customizeMenu(config);
    } else {
        $.getJSON('/admin/user/get-config', function (data) {
            config = data;
            customizeMenu(config);
            Cookie.set('config', JSON.stringify(config), 0);
        });
    }
    // init menu collapse on load
    $('.navbar-brand, .side-menu-container, .side-menu-container *').on('click', function(event) {
        if (window.innerWidth > 768) {
            return
        }
        event.stopPropagation();

        $('.app-container').toggleClass("expanded");
        $('.hamburger.btn-link').toggleClass("is-active");
        return false;
    });    
});

// show buildings / expense / chart menu
function customizeMenu(config)
{
    // show expense menu if user has permission
    if (config.show_expense) {
        $('.side-menu a[href$="/expenses"]').closest('li').show();
    }
    // show chart menu if user has permission
    if (config.show_charts) {
        $('.side-menu a[href$="/charts"]').closest('li').show();
    }
    // show select building if user has more than one building
    let buildings = config.building_list;
    let dropDown = $('.dropdown a[href="#-1-dropdown-element"]').closest('.dropdown');
    //buildings = buildings != null ? JSON.parse(buildings) : null;
    // create dropdown for buildings
    if (buildings != null && Object.keys(buildings).length > 1) {
        $(dropDown).find('a').first().css('visibility', 'visible');
        let sample = $(dropDown).find('li').first();
        let activeBuilding = Cookie.get('active_building');
        $.each(buildings, function(key, value) {
            let newLi = $(sample).clone();
            // highlight active building
            if (key == activeBuilding) {
                $(newLi).addClass('active');
            }
            $(newLi).find('a').on('click', () =>{
                Cookie.set('active_building', key, 0);
            })
            .attr('href', '/admin/building/' + key + '?next=' + encodeURIComponent(document.location.href)).find('.title').text(value);
            $(dropDown).find('ul').append(newLi);
        });
        $(sample).remove();
    } else {
        $(dropDown).remove();
    }
}


//############################## Firebase #####################################

var firebase;

function initFirebase()
{
    if (firebase && firebase.apps && firebase.apps.length) {
        initFireBaseMessaging(firebase.messaging());
        return;
    }

    let firebaseConfig = {
        apiKey: "AIzaSyD1LRcayoFm3Ks3rVikJA4BihMxWH3T6vs",
        authDomain: "sharj-master.firebaseapp.com",
        projectId: "sharj-master",
        storageBucket: "sharj-master.appspot.com",
        messagingSenderId: "191952719645",
        appId: "1:191952719645:web:05ccb89f2d8bf12b4edbf4",
        measurementId: "G-MS0812CX14"
    };
    
    firebase.initializeApp(firebaseConfig);
    const messaging = firebase.messaging();

    //initFireBaseMessaging(messaging);

    messaging.onMessage(function (payload) {
        console.log(payload);
        const notificationOption={
            body:payload.notification.body,
            icon:payload.notification.icon
        };

        if(Notification.permission==="granted"){
            var notification=new Notification(payload.notification.title,notificationOption);

            notification.onclick=function (ev) {
                ev.preventDefault();
                window.open(payload.notification.click_action, '_blank');
                notification.close();
            }
        }
    });

    messaging.onTokenRefresh(function () {
        messaging.getToken()
            .then(function (newtoken) {
                console.log("New Token : "+ newtoken);
            })
            .catch(function (reason) {
                console.log(reason);
            })
    });
    firebaseTimeout = setTimeout(function () {
        initFireBaseMessaging(messaging);
    }, 100);
}
var firebaseInterval;

function initFireBaseMessaging(messaging)
{
    if (firebaseTimeout) clearInterval(firebaseInterval);
    messaging.requestPermission()
        .then(function () {
            console.log("Notification Permission");
            return messaging.getToken();
        })
        .then(function (token) {
            console.log("Token : "+token);
            $.ajax({
                url: '/admin/user/set-token',
                type: 'POST',
                data: {
                    token: token
                },
                success: function (data) {
                    Cookie.remove('firebase_token');
                    if (data.status === 'success') {
                        Cookie.set('firebase_token', '1', 365);
                    }
                    //alert(token);
                    if (screen.availWidth > 768) {
                        $('.notification-text').text('فعال شد').closest('.widget').find('input, button, a')
                            .attr('disabled', 'disabled').addClass('btn-default').addClass('btn-primary');
                        $('a:not([disabled])').first().focus();
                    } else {
                        $('.notification-text').closest('.widget').toggle(500);
                    }
                }
            });
                    
        })
        .catch(function (reason) {
            if (reason.code == 'messaging/permission-blocked') {
                console.log("Notification Permission Blocked");
                toastr.warning("فعالسازی اطلاعیه مسدود شده است!<br>لطفا از قسمت نوار آدرس، آن را فعال نمایید.", "اخطار", {
                    timeOut: 10000,
                    extendedTimeOut: 10000,
                    rtl: true,
                    closeButton: true,
                    preventDuplicates: true,
                    progressBar: true,
                });
                Cookie.remove('firebase_token');
                return;
            }
            firebaseTimeout = setTimeout(function () {
                initFireBaseMessaging(messaging);
            }, 2000);
        });
}


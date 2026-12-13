<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
    
        <title>کارامل</title>
    
        <!-- Fonts -->
    
        <!-- Styles -->
        <link href="/vendor/bootstrap-5.1.3/css/bootstrap.css" rel="stylesheet">
        <link href="/vendor/bootstrap-5.1.3/css/bootstrap.rtl.css" rel="stylesheet">
        <link href="/fonts/vazir/vazir.css" rel="stylesheet">
        <style>
            * {
                font-family: Vazir;
            }
            body {
                min-height: 100vh;
                background: linear-gradient(90deg, #ffffff, #b4b4b4);
            }
            .container {
                display: flex;
                align-items: center;
                justify-content: center;
                min-height: 100vh;
            }
    
            .login.card-header {
                overflow: hidden;
                height: 490px;
            }
    
            .login.card-header-wraper {
                overflow: hidden;
                height: 490px;
            }
    
            .screen {		
                background: linear-gradient(90deg, #a49f54, #b8b278);		
                position: relative;	
                height: 600px;
                width: 360px;	
                box-shadow: 0px 0px 24px #969056;
                overflow: hidden;
                border: none;
            }
    
            /* .screen__content {
                z-index: 1;
                position: relative;	
                height: 100%;
                top: 0;
                left: 0;
            }
    
            .screen__background__shape {
                transform: rotate(-45deg);
                position: relative;
                top: 0;
                left: 0;
            }
    
            .screen__background__shape1 {
                height: 620px;
                width: 620px;
                background: #FFF;	
                top: -70px;
                left: 160px;	
                border-radius: 72px;
            }
    
            .screen__background__shape2 {
                height: 220px;
                width: 220px;
                background: #aca763;	
                top: -172px;
                left: 0;	
                border-radius: 32px;
            }
    
            .screen__background__shape3 {
                height: 540px;
                width: 190px;
                background: linear-gradient(270deg, #a49f54, #b8b278);
                top: -24px;
                left: 0;	
                border-radius: 32px;
            }
    
            .screen__background__shape4 {
                height: 400px;
                width: 200px;
                background: #b9b37b;	
                top: 420px;
                left: 50px;	
                border-radius: 60px;
            } */
    
            .login {
                width: 360px;
                padding: 10px;
                padding-top: 110px;
            }
            
            .slide {
                position: absolute;
                width: 310px;
            }

            .slide-1 {
                left: 0;
            }

            .slide-2 {
                left: -360px;
            }
    
            .login__field {
                padding: 20px 0px;	
                position: relative;	
            }
    
            .login__icon {
                position: absolute;
                top: 30px;
                color: #b5a675;
            }
    
            .login__input {
                border: none;
                border-bottom: 2px solid #d4d4d1;
                background: none;
                padding: 10px;
                padding-left: 24px;
                font-weight: 700;
                width: 75%;
                transition: .2s;
            }
    
            .login__input:active,
            .login__input:focus,
            .login__input:hover {
                outline: none;
                border-bottom-color: #9d9e67;
            }
    
            .login__submit {
                background: #fff;
                font-size: 14px;
                margin-top: 30px;
                padding: 16px 20px;
                border-radius: 26px;
                border: 1px solid #e8e8d3;
                text-transform: uppercase;
                font-weight: 700;
                display: flex;
                align-items: center;
                width: 75%;
                color: #9d9548;
                box-shadow: 0px 2px 2px #969056;
                cursor: pointer;
                transition: .2s;
            }
    
            .login__text {
                float: right;
            }
    
            .login__submit:active,
            .login__submit:focus,
            .login__submit:hover {
                border-color: #9e9667;
                outline: none;
            }
    
            .button__icon {
                font-size: 24px;
                margin-left: auto;
                color: #b5af75;
            }

            .carousel-item {
                min-height: 480px;
            }
    
        </style>
        <!-- JS -->
        <script src="/vendor/jquery-3.6.0/jquery-3.6.0.min.js"></script>
        <script src="/vendor/bootstrap-5.1.3/js/bootstrap.min.js"></script>
    
    </head>
    
    <body>
        <div class="container">
            <div class="header"></div>
            <div class="main">
                <div class="card login screen">
                    <!-- <div class="card-header">
                        <div class="card-header-wraper">
                            <div class="card-header-content">
                
                            </div>
                        </div>
                    </div> -->
                    <div class="card-body mobile">
                        <div class="slide slide-1">
                            <div class="login__field">
                                <i class="login__icon fas fa-user"></i>
                                <input type="text" id="mobile" class="login__input phone" placeholder="تلفن همراه" title="لطفا شماره همراه را به صورت صحیح ثبت کنید" required minlength="11" maxlength="11">
                            </div>
                            <button type="button" class="button login__submit">
                                <span class="button__text">ارسال کد</span>
                                <i class="button__icon fas fa-chevron-right"></i>
                            </button>
                            <div>
                                
                            </div>
                            <button type="button" class="button login__submit" onclick="document.location.href='/demo'">
                                <span class="button__text">دمو</span>
                                <i class="button__icon fas fa-chevron-right"></i>
                            </button>
                        </div>
                    </div>

                    <div class="card-body otp d-none">
                        <div class="slide slide-2">
                            <div class="login__field">
                                <i class="login__icon fas fa-user"></i>
                                <input type="text" class="login__input code" placeholder="کد تایید" value="" autocomplete="off" title="" minlength="5" maxlength="5">
                            </div>
                            <button type="button" class="button login__submit">
                                <span class="button__text">ورود</span>
                                <i class="button__icon fas fa-chevron-right"></i>
                            </button>
                        </div>
                    </div>

                    <div class="card-body building d-none">
                        <div class="slide slide-3">
                            {{-- <button type="button" class="button login__submit">
                                <span class="button__text">ساختمان ۱</span>
                                <i class="button__icon fas fa-chevron-right"></i>
                            </button> --}}
                        </div>
                        {{-- <div class="screen__content">
                            <form class="login" action="{{ route('auth.otp') }}" method="post" onsubmit="login(this); return false;">

                            </form>
                        </div> --}}
    
                        {{-- <div class="screen__background">
                            <span class="screen__background__shape screen__background__shape4"></span>
                            <span class="screen__background__shape screen__background__shape3"></span>
                            <span class="screen__background__shape screen__background__shape2"></span>
                            <span class="screen__background__shape screen__background__shape1"></span>
                        </div> --}}
                    </div>
                </div>
            </div>
            <div class="footer"></div>
        </div>
    </body>
<script>
    $(function () {
        // token exists
        let token = Cookie.get('token');
        if (token && token.length > 0) {
            window.location.href = '{{ route('voyager.dashboard') }}';
            return;
        }
        $('.mobile button.login__submit').on('click', sendOTP);
        $('.otp button.login__submit').on('click', verifyOTP);
    });

    function sendOTP(event)
    {
        Cookie.set('config', null, -1);

        if (!$('.login__input.phone').val()) {
            $('.login__input.phone').focus();
            return false;
        }
        $.ajax({
            url: '{{ route('auth.otp') }}',
            method: 'post',
            data: {
                mobile: $('.login__input.phone').val(),
                _token: '{{ csrf_token() }}',
            },
            dataType: 'json',
            success: function (data) { // success
                $('.card-body').addClass('d-none');
                $('.otp').removeClass('d-none');
                $('.login__input.code').focus();
            },
            error: function (data, a, b) { // error
                alert('شماره موبایل نامعتبر می‌باشد')
            },
        });
        return false;
    }

    function verifyOTP(buildingId)
    {
        if (typeof buildingId == 'number') {
            Cookie.set('active_building', buildingId, 0);
        } else {
            Cookie.set('active_building', 0, 0);
        }
        
        if (!$('.login__input.code').val()) {
            $('.login__input.code').focus();
            return false;
        }
        $.ajax({
            url: '{{ route('auth.verify') }}',
            method: 'post',
            data: {
                mobile: $('.login__input.phone').val(),
                code: $('.login__input.code').val(),
                building_id: typeof buildingId == 'number' ? buildingId : null, 
                _token: '{{ csrf_token() }}',
            },
            dataType: 'json',
            success: function (data) { // success          
                if (data.building_list && Object.keys(data.building_list).length > 1) {
                    $('.card-body').addClass('d-none');
                    $('.building').removeClass('d-none');
                    $('.building .slide').html('');
                    $.each(data.building_list, function (index, value) {
                        $('.building .slide').append('<button type="button" class="button login__submit" data-id="' + index + '">' + value + '</button>');
                    });
                    $('.building .slide button').on('click', function() {
                        verifyOTP(parseInt($(this).data('id')));
                    });
                    Cookie.set('buildings', JSON.stringify(data.building_list), 0);
                } else {
                    //todo: store token in cookie
                    Cookie.set('token', data.token, 365);
                    window.location.href = '{{ route('voyager.dashboard') }}';
                }
            },
            error: function (data, a, b) { // error
                console.log(data, a, b)
                alert('کد ارسالی نامعتبر می‌باشد')
            },
        });
        return false;
    }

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
            Cookie.create(name, "", -1);
        }

    };
</script>
</html>
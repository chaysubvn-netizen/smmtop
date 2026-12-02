<!DOCTYPE html>
<html lang="en">

<head>
    @include('landing.partials.structured-data')
    <meta charset="utf-8" />
    <title>{{ $seo['title'] }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="google" content="notranslate">
    <meta name="googlebot" content="notranslate">
    <meta name="description" content="{{ $seo['description'] }}">
    <meta name="keywords" content="{{ $seo['keywords'] }}">
    <meta name="author" content="{{ $seo['author'] }}">

    <meta property="og:title" content="{{ $og['title'] }}">
    <meta property="og:description" content="{{ $og['description'] }}">
    <meta property="og:image" content="{{ $og['image'] }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:url" content="{{ $og['url'] }}">
    <meta property="og:site_name" content="{{ $og['site_name'] }}">
    <meta property="og:type" content="website">

    <meta name="twitter:card" content="{{ $twitter['card'] }}">
    <meta name="twitter:title" content="{{ $twitter['title'] }}">
    <meta name="twitter:description" content="{{ $twitter['description'] }}">
    @if(!empty($twitter['image']))
        <meta name="twitter:image" content="{{ $twitter['image'] }}">
    @endif

    <!-- App favicon -->
    <link rel="shortcut icon" href="{{ $faviconUrl }}">

<style>.integration-fixed {
  position: fixed;
  z-index: 10000000;
  display: flex;
  flex-direction: column;
  justify-content: center;
  padding: 24px;
  row-gap: 12px;
}
.integration-fixed__top-left {
  top: 0;
  left: 0;
}
.integration-fixed__top-right {
  top: 0;
  right: 0;
}
.integration-fixed__bottom-left {
  bottom: 0;
  left: 0;
}
.integration-fixed__bottom-right {
  bottom: 0;
  right: 0;
}
</style>


<link href="https://storage.perfectcdn.com/libs/jquery/1.12.4/jquery.min.js" rel="preload" as="script">
<link href="https://storage.perfectcdn.com/global/w82r49ty22j6xm3c.js" rel="preload" as="script">
<link href="https://storage.perfectcdn.com/global/nxec5tyggn4cnejz.js" rel="preload" as="script">
<link href="https://storage.perfectcdn.com/global/nshuqs98ltgnguf8.js" rel="preload" as="script">
<link href="https://storage.perfectcdn.com/global/phlydpr1stg2y4yw.js" rel="preload" as="script">
<link href="https://storage.perfectcdn.com/1beump/9i02w7wjrl26otfh.js" rel="preload" as="script">
<link href="https://storage.perfectcdn.com/1beump/d0j7ichz53tajx0p.js" rel="preload" as="script">


  <link rel="stylesheet"
    href="https://storage.perfectcdn.com/1beump/ld7i0oyichfy30og.css">

    <link rel="stylesheet" type="text/css" href="https://storage.perfectcdn.com/1beump/kkdhdl1t0zfjdy43.css">
    <link rel="stylesheet" type="text/css" href="https://storage.perfectcdn.com/1beump/w2f9sm39a0frxesa.css">
    <link rel="stylesheet" type="text/css" href="https://storage.perfectcdn.com/libs/bootstrap-datetimepicker/4.17.47/bootstrap-datetimepicker.min.css">
    <link rel="stylesheet" type="text/css" href="https://storage.perfectcdn.com/css/font-awesome/css/all.min.css">
    <link rel="stylesheet" type="text/css" href="https://storage.perfectcdn.com/global/tbnezhijk3f7fiud.css">
    <link rel="stylesheet" type="text/css" href="https://storage.perfectcdn.com/global/iq3lapomcplioun9.css">
  
  
  <!--  Some CDN Link From Old Theme -->
  <link rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-select/1.13.2/css/bootstrap-select.min.css">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.12.2/umd/popper.min.js"></script>

  
  <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.css" />
  <link rel="stylesheet" type="text/css"
    href="https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick-theme.css" />
    <!-- <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script> -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/Swiper/9.4.1/swiper-bundle.css"
    integrity="sha512-Aeqz1zfbRIQHDPsvEobXzaeXDyh8CUqRdvy6QBCQEbxIc/vazrTdpjEufMbxSW61+7a5vIDDuGh8z5IekVG0YA=="
    crossorigin="anonymous" referrerpolicy="no-referrer" />
    <!--  /// Some CDN Link From Old Theme -->
</head>

<body class="noAuth" >
      <nav class="navbar navbar-expand-lg navbar-light bg-light navbar-static-top" id="navbar">
      <div class="container">
        <a class="navbar-brand" href="/">
          <!-- <img src="{{ $logoUrl }}" alt="{{ $siteName }}" title=""> -->
          <img src="{{ $logoUrl }}" alt="{{ $siteName }}" title="">
        </a>
        <button class="navbar-toggler nav__btn" type="button" data-bs-toggle="collapse"
          data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false"
          aria-label="Toggle navigation" onclick="navToggleMob()">
          <!-- <img src="https://res.cloudinary.com/grow-follows/image/upload/v1687542986/Menu_d5wrxu.svg" class="nav__btn__icon" alt=""> -->
          <i class="fas fa-bars"></i>
        </button>
        <div class="collapse navbar-collapse" id="navbarSupportedContent">
          <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                        <li class="nav-item">
              <a class="nav-link  active " href="/" >
                                <i class="navbar-icon fas fa-user"></i>
                               Trang Chủ
              </a>
            </li>
                        <li class="nav-item">
              <a class="nav-link " href="/client/api" >
                                <i class="navbar-icon fas fa-sitemap"></i>
                                API
              </a>
            </li>
                        <li class="nav-item">
              <a class="nav-link " href="/auth/register" >
                                <i class="navbar-icon fas fa-user-plus"></i>
                                Sign up
              </a>
            </li>
                      </ul>
          <div class="navbar-nav m-auto">
            <a href="/auth/login" class="signup_btn_nav">Login</a>
          </div>
        </div>
      </div>
    </nav>

          <main id="notLogin">
    <style>
   #notLogin {
      padding-top: 0px;
   }
</style>
<section id="hero_v3">
  <meta name="cryptomus" content="38214671" />
   <div class="hero__dott__1">
      <img src="https://storage.perfectcdn.com/770smr/wle434rkr36grmr2.webp" class="dot_icon" alt="" loading="lazy">
   </div>
   <div class="hero_nion">
      <img src="https://storage.perfectcdn.com/770smr/5s35ykq2y8buurip.webp" class="img-fluid" alt="" loading="lazy">
   </div>
   <div class="container">
      <div class="row d-flex align-items-center">
         <div class="col-lg-6 col-md-6 col-12 hero____content">
            <div class="hero_content_v3">
               <h4>{{ $siteName }} - #1</h4>
               <h1>
                  Cheap SMM Panel
               </h1>
               <p>
                  Boost your online presence today with our Cheap SMM Panel – the ultimate solution for social media
                  success! {{ $siteName }} is a SMM Panel with more then 3 years on the market and 1919471
                  Orders processed successfully until now!
               </p>
               <div class="mt-4">
                  <a href="/auth/register" class="btn btn__home" style="color: #212529!important; background-color: #00E889;">Get Started Now</a>
               </div>
            </div>
         </div>
         <div class="col-lg-6 col-md-6 col-12 banner___Images">
            <div class="hero__image">
               <img src="https://storage.perfectcdn.com/770smr/m15u8uz0s58ytmcz.webp" alt="" class="pos_absoulte icon_lv"
                  loading="lazy">
               <img src="https://i.ibb.co/hxQWsdBw/4.png" alt="" class="main_image img-fluid" style="max-height: 600px; object-fit: contain; transform: scale(1.2);"
                  loading="lazy">
               <img src="https://storage.perfectcdn.com/770smr/wle434rkr36grmr2.webp" class="dot_icon2" alt="" loading="lazy">
            </div>
         </div>
      </div>
   </div>
</section>

<section id="top_smm">
   <div class="container">
      <div class="row">
         <div class="col-lg-12 col-md-12 col-12">
            <div class="section__v3__tts">
               <h2 class="website-title text-center">Our top smm services</h2>
               <p class="website-descriptions text-center">
                  We have variety of cheapest smm services on <a href="/"
                     class="text-home-primary">{{ $siteName }}</a> you can <a href="/client/levels"
                     class="text-home-primary">check our services here.</a>
               </p>
            </div>
            <div class="top_smm_services_group">
               <div class="service_groups services_group1">
                  <div class="service__item item1">
                     <div class="icon">
                        <img src="https://storage.perfectcdn.com/770smr/uw9ehhaptg0zfit1.webp" alt="" loading="lazy">
                     </div>
                     <div class="txt">
                        Facebook
                     </div>
                  </div>
                  <div class="service__item item2">
                     <div class="icon">
                        <img src="https://storage.perfectcdn.com/770smr/7t7wfsawd1ilyk44.webp" alt="" loading="lazy">
                     </div>
                     <div class="txt">
                        Instagram
                     </div>
                  </div>
                  <div class="service__item item3">
                     <div class="icon">
                        <img src="https://storage.perfectcdn.com/770smr/zprs2n3xrhg8o3o3.webp" alt="" loading="lazy">
                     </div>
                     <div class="txt">
                        Twitter
                     </div>
                  </div>
               </div>
               <div class="service_groups services_group2">
                  <div class="service__item item4">
                     <div class="icon">
                        <img src="https://storage.perfectcdn.com/770smr/rh2io599epgi0ek5.webp" alt="" loading="lazy">
                     </div>
                     <div class="txt">
                        Tiktok
                     </div>
                  </div>
                  <div class="service__item item5">
                     <div class="icon">
                        <img src="https://storage.perfectcdn.com/770smr/j2ll0ou1obd4c3i1.webp" alt="" loading="lazy">
                     </div>
                     <div class="txt">
                        Spotify
                     </div>
                  </div>
                  <div class="service__item item6">
                     <div class="icon">
                        <img src="https://storage.perfectcdn.com/770smr/ai350phdh2ztlxe1.webp" alt="" loading="lazy">
                     </div>
                     <div class="txt">
                        Youtube
                     </div>
                  </div>
               </div>
            </div>
         </div>
      </div>
   </div>
</section>


<section id="statistics">
   <div class="dotted_img">
      <img src="https://storage.perfectcdn.com/770smr/wle434rkr36grmr2.webp" class="img-fluid" alt="" loading="lazy">
   </div>
   <div class="statis_bg">
      <img src="https://storage.perfectcdn.com/770smr/mw9w8qosw7oohj7j.webp" class="img-fluid" alt="" loading="lazy">
   </div>
   <div class="container">
      <div class="row">
         <div class="col-lg-12 col-md-12 col-12">
            <div class="statistics_wraper">
               <div class="row">
                  <div class="col-lg-8 col-md-12 col-12">
                     <div class="statistic_content">
                        <h2 class="website-title">Statistics of {{ $siteName }}</h2>
                        <p class="website-descriptions">
                           {{ $siteName }} clients exist all over the world and we have over 50 million active clients with
                           over 5000 active services. Our clients work with us because of the quality we offer.
                           {{ $siteName }} offers the cheapest services in the world, and at the same time, our team is
                           always working hard to maintain their quality so that you can get long term results.
                        </p>
                        <a href="/auth/register" class="btn btn__home" style="color: #212529!important;">Get Started Now</a>
                         
                     </div>
                  </div>


                  <div class="col-lg-4 col-md-12 col-12">
                     <div class="stastics_wraper">
                        <div class="statics__item">
                           <div class="ss_icon">
                              <img src="https://storage.perfectcdn.com/770smr/xrgh987t2rp28cqf.webp" class="img-fluid" alt=""
                                 loading="lazy">
                           </div>
                           <div class="ss_text">
                              <h6>Prices Starting From</h6>
                              <h4>0.0001$/1k</h4>
                           </div>
                        </div>
                        <div class="statics__item">
                           <div class="ss_icon">
                              <img src="https://storage.perfectcdn.com/770smr/opqq84bcorp4cyeq.webp" class="img-fluid" alt=""
                                 loading="lazy">
                           </div>
                           <div class="ss_text">
                              <h6>Orders Completed</h6>
                              <h4>1919471</h4>
                           </div>
                        </div>
                        <div class="statics__item">
                           <div class="ss_icon">
                              <img src="https://storage.perfectcdn.com/770smr/eieuwouwkem5f1o5.png" class="img-fluid" alt=""
                                 loading="lazy">
                           </div>
                           <div class="ss_text">
                              <h6>Total Services</h6>
                              <h4>
                                 2019
                              </h4>
                           </div>
                        </div>
                     </div>
                  </div>
               </div>
            </div>
         </div>
      </div>
   </div>
</section>

<!-- New Section -->
<section id="hero_v3">
   <div class="hero__dott__1">
      <img src="https://storage.perfectcdn.com/770smr/wle434rkr36grmr2.webp" class="dot_icon" alt="" loading="lazy">
   </div>
   <div class="hero_nion">
      <img src="https://storage.perfectcdn.com/770smr/5s35ykq2y8buurip.webp" class="img-fluid" alt="" loading="lazy">
   </div>
   <div class="container">
      <div class="row d-flex align-items-center">
         <div class="col-lg-6 col-md-6 col-12 hero____content">
            <div class="hero_content_v3 text-center text-md-start mb-3 mb-md-0">
               <h2 class="website-title">
                  Cheapest and Fast SMM Services
               </h2>
               <p>
                  There is no denying social media's growth. It has altered how we engage with one another and
                  communicate with one another, and it is still expanding quickly. Social media users view, comment on,
                  and share popular text and video material on their personal social media profiles. You can develop the
                  necessary abilities to control the social media virality phenomenon and profit from it.
               </p>
               <div class="text-center text-md-start mb-4">
                  <a href="/srvices" class="btn btn__home" style="color: #212529!important;">
                     Services
                  </a>
               </div>

            </div>
         </div>
         <div class="col-lg-6 col-md-6 col-12 banner___Images">
            <div class="hero__image">
               <img src="https://storage.perfectcdn.com/770smr/15ltswmkq3z1mq7q.webp" alt="" class="pos_absoulte icon_fb"
                  loading="lazy">
               <img src="https://storage.perfectcdn.com/770smr/r8naydmc7qqwna4h.webp" alt="" class="pos_absoulte icon_ig"
                  loading="lazy">
               <img src="https://storage.perfectcdn.com/770smr/m15u8uz0s58ytmcz.webp" alt="" class="pos_absoulte icon_lv"
                  loading="lazy">
               <img src="https://storage.perfectcdn.com/770smr/m65ytlt6g1xsctwx.webp" alt="" class="main_image"
                  loading="lazy">
               <img src="https://storage.perfectcdn.com/770smr/wle434rkr36grmr2.webp" class="dot_icon2" alt="" loading="lazy">
            </div>
         </div>
      </div>
   </div>
</section>
<!-- End New Section -->
<section id="whyChooseUs">
   <div class="bg__nion">
      <img src="https://storage.perfectcdn.com/770smr/bw5or0ntg4jqzequ.webp" class="whybg1 img-fluid" alt="" loading="lazy">
      <img src="https://storage.perfectcdn.com/770smr/yh5pqg4arro3ta8w.webp" class="whybg2 img-fluid" alt="" loading="lazy">
      <img src="https://storage.perfectcdn.com/770smr/32hix325dbbeag6i.webp" alt="" class="why_rign" loading="lazy">
      <img src="https://storage.perfectcdn.com/770smr/wle434rkr36grmr2.webp" alt="" class="dotted_img" loading="lazy">
   </div>
   <div class="container">
      <div class="row">
         <div class="col-lg-12 col-12">
            <h2 class="website-title text-center">Why you should buy SMM Panel <br> Services
               from {{ $siteName }}?
            </h2>
         </div>
      </div>
      <div class="row">
         <div class="col-lg-4 col-md-12 col-12">
            <div class="why-item why_first_item">
               <div class="why-item-inner">
                  <div class="why-item-content">
                     <h2 class="why-item-title">User Friendly <br> Dashboard</h2>
                     <p>
                        {{ $siteName }} dashboard super friendly and you will get all the info you need from your dashboard.
                        We only sell active and real activities that stay forever. Our social media services are very
                        fast & up to date
                     </p>
                     <a href="/auth/register" class="btn btn_outline btn__home">Signup Now</a>
                  </div>
                  <div class="why-item-img">
                     <img src="https://storage.perfectcdn.com/770smr/4gxekf8lntbzysl8.webp" class="img-fluid" alt=""
                        loading="lazy">
                  </div>
               </div>

            </div>
         </div>
         <div class="col-lg-8 col-md-12 col-12">
            <div class="row">
               <div class="col-lg-6 col-md-6 col-12">
                  <div class="why-item">
                     <h2 class="why-item-title">Free Child Panel</h2>
                     <p>
                        {{ $siteName }} offer Free Child Panel like us ( different design ) to Elite, VIP or Master Members
                        for life time
                     </p>
                     <a href="/auth/register" class="btn btn__home btn_fill">Signup Now</a>
                     <div class="why_itme_imggss">
                        <img src="https://storage.perfectcdn.com/770smr/ip9to7hb9a4ipitn.webp" class="img-fluid" alt=""
                           loading="lazy">
                     </div>
                  </div>
               </div>
               <div class="col-lg-6 col-md-6 col-12">
                  <div class="why-item">
                     <h2 class="why-item-title">Cheapest price</h2>
                     <p>
                        {{ $siteName }} offer cheapest price services in whole market. We can beat any smm reseller panel in
                        market
                     </p>
                     <a href="/auth/register" class="btn btn__home btn_outline">Signup Now</a>
                     <div class="why_itme_imggss">
                        <img src="https://storage.perfectcdn.com/770smr/2amsl172sbdcn3pb.webp" class="img-fluid" alt=""
                           loading="lazy">
                     </div>
                  </div>
               </div>
            </div>
            <div class="row">
               <div class="col-12">
                  <div class="why-item fourth_item">
                     <h2 class="why-item-title">Boost your online business or <br> social account with Us</h2>
                     <p class="w-50">
                        {{ $siteName }} build strong relationships with their customers based on quality services. We offer
                        affordable SMM Panel services with 24/7 support.
                     </p>
                     <a href="/auth/register" class="btn btn__home btn_fill">Signup Now</a>
                     <div class="why_itme_imggss">
                        <img src="https://storage.perfectcdn.com/770smr/ya59ajgybwollht7.webp" class="img-fluid" alt=""
                           loading="lazy">
                     </div>
                  </div>
               </div>
            </div>
         </div>
      </div>
   </div>
</section>


<section id="ourFeatures">
   <div class="container">
      <div class="row">
         <div class="col-lg-12">
            <h2 class="website-title text-center">Our features you can get</h2>
         </div>
         <div class="col-lg-12 col-12">

            <!-- Slider main container -->
            <div class="swiper">
               <!-- Additional required wrapper -->
               <div class="swiper-wrapper">
                  <!-- Slides -->
                  <div class="swiper-slide">
                     <div class="feature-item">
                        <div class="icon">
                           <img src="https://storage.perfectcdn.com/770smr/h8yksdqlxdcxqsgt.webp" class="img-fluid" alt=""
                              loading="lazy">
                        </div>
                        <h3>100% Organic SMM Services</h3>
                        <p>
                           {{ $siteName }} offers 100% real SMM activities and for this purpose our social media team drives
                           millions of visitors to our clients' posts or accounts.
                        </p>
                     </div>
                  </div>
                  <div class="swiper-slide">
                     <div class="feature-item">
                        <div class="icon">
                           <img src="https://storage.perfectcdn.com/770smr/4iqos4bhls84lsjg.webp" class="img-fluid" alt=""
                              loading="lazy">
                        </div>
                        <h3>Quality Service Guarantee</h3>
                        <p>
                           The standard of our services is very high because our SMM Panel team is very dedicated and
                           well trained. We also offer 100% money back guarantee.
                        </p>
                     </div>
                  </div>
                  <div class="swiper-slide">
                     <div class="feature-item">
                        <div class="icon">
                           <img src="https://storage.perfectcdn.com/770smr/jl3w0wtng4wg2cof.webp" class="img-fluid" alt=""
                              loading="lazy">
                        </div>
                        <h3>24 / 7 Support Service</h3>
                        <p>
                           The {{ $siteName }} support team is well trained and always ready to help you with everything. We
                           offer 24 / 7 support in a friendly environment.
                        </p>
                     </div>
                  </div>
                  <div class="swiper-slide">
                     <div class="feature-item">
                        <div class="icon">
                           <img src="https://storage.perfectcdn.com/770smr/h8yksdqlxdcxqsgt.webp" class="img-fluid" alt=""
                              loading="lazy">
                        </div>
                        <h3>100% Organic SMM Services</h3>
                        <p>
                           {{ $siteName }} offers 100% real SMM activities and for this purpose our social media team drives
                           millions of visitors to our clients' posts or accounts.
                        </p>
                     </div>
                  </div>
                  <div class="swiper-slide">
                     <div class="feature-item">
                        <div class="icon">
                           <img src="https://storage.perfectcdn.com/770smr/4iqos4bhls84lsjg.webp" class="img-fluid" alt=""
                              loading="lazy">
                        </div>
                        <h3>Quality Service Guarantee</h3>
                        <p>
                           The standard of our services is very high because our SMM Panel team is very dedicated and
                           well trained. We also offer 100% money back guarantee.
                        </p>
                     </div>
                  </div>
                  <div class="swiper-slide">
                     <div class="feature-item">
                        <div class="icon">
                           <img src="https://storage.perfectcdn.com/770smr/jl3w0wtng4wg2cof.webp" class="img-fluid" alt=""
                              loading="lazy">
                        </div>
                        <h3>24 / 7 Support Service</h3>
                        <p>
                           The {{ $siteName }} support team is well trained and always ready to help you with everything. We
                           offer 24 / 7 support in a friendly environment.
                        </p>
                     </div>
                  </div>


               </div>
               <!-- If we need pagination -->
               <div class="swiper-pagination"></div>
            </div>





         </div>
      </div>
   </div>
</section>


<section id="faq">
   <div class="faq__effect__img">
      <img src="https://storage.perfectcdn.com/770smr/kdq110grt23m1fr4.webp" alt="" class="ploygon2__faq" loading="lazy">
      <img src="https://storage.perfectcdn.com/770smr/5yyhhnq5d3u9c1bn.webp" alt="" class="ploygon1__faq" loading="lazy">
      <img src="https://storage.perfectcdn.com/770smr/jkjjyt3s80t2gs9l.webp" alt="" class="ring__faq" loading="lazy">
   </div>
   <div class="container">
      <div class="row d-flex align-items-center">
         <div class="col-lg-6 col-md-12 col-12">
            <h2 class="website-title">Frequently Asked <br> Questions </h2>
            <p class="website-descriptions">
               The SMM panel is basically a social media marketing panel where you can buy targeted actions like
               (followers, likes, subscribers, views, tweets, shares, etc.) but we also understand that our clients may
               have many questions, and we have prepared some of the most important and frequently asked questions in
               order to clear up any confusion regarding the Purpose and Process of the {{ $siteName }} SMM Panel. After
               viewing the FAQ, it will be easy for you to place an order with us.
            </p>
            <a href="" class="btn btn__home">Contact Us</a>
         </div>
         <div class="col-lg-6 col-md-12 col-12">
            <div id="faq-acc">
               <div class="accordion accordion-flush" id="accordionFlushExample">
                  <div class="accordion-item">
                     <h2 class="accordion-header" id="flush-headingOne">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                           data-bs-target="#flush-collapseOne" aria-expanded="false" aria-controls="flush-collapseOne">
                           <h4>What is SMM PANEL?</h4>
                        </button>
                     </h2>
                     <div id="flush-collapseOne" class="accordion-collapse collapse" aria-labelledby="flush-headingOne"
                        data-bs-parent="#accordionFlushExample">
                        <div class="accordion-body">
                           <p>
                              <a href="https://{{ $siteName }}.com/" tabindex="0"> Smm panel</a> is a panel where you can
                              buy social media ( Facebook, Twitter, Instagram, YouTube, Spotify, Tiktok, and other
                              social media ) likes, followers, views, Comments, Subscribers, and as well as Website
                              traffic. Customers choose the <a href="https://{{ $siteName }}.com/" tabindex="0">cheapest smm
                                 panel</a> because of its cheap price, faster delivery, and all social media services
                              available on 1 website.
                           </p>
                        </div>
                     </div>
                  </div>
                  <div class="accordion-item">
                     <h2 class="accordion-header" id="flush-headingSeven">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                           data-bs-target="#flush-collapseSeven" aria-expanded="false"
                           aria-controls="flush-collapseSeven">
                           <h4>Is SMM Panel Safe?</h4>
                        </button>
                     </h2>
                     <div id="flush-collapseSeven" class="accordion-collapse collapse"
                        aria-labelledby="flush-headingSeven" data-bs-parent="#accordionFlushExample">
                        <div class="accordion-body">
                           <p class="txt">
                              The SMM panels on our platform are extremely safe, protected against DDoS assaults, and
                              updated frequently. Additionally, each and every one of them possesses a certificate,
                              which is crucial for protecting the privacy of your clients' and your own personal
                              information.
                           </p>
                        </div>
                     </div>
                  </div>
                  <div class="accordion-item">
                     <h2 class="accordion-header" id="flush-headingTwo">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                           data-bs-target="#flush-collapseTwo" aria-expanded="false" aria-controls="flush-collapseTwo">
                           <h4>How does {{ $siteName }} Work?</h4>
                        </button>
                     </h2>
                     <div id="flush-collapseTwo" class="accordion-collapse collapse" aria-labelledby="flush-headingTwo"
                        data-bs-parent="#accordionFlushExample">
                        <div class="accordion-body">
                           <p class="txt">
                              {{ $siteName }} assist you in connecting and interacting with a bigger base of current and
                              potential customers. SMM panels assist you in spreading fresh updates about your company
                              to a larger audience when you post about a product. We work with you as a Facebook or
                              Instagram business to enhance your engagement and conversion.
                           </p>
                        </div>
                     </div>
                  </div>
                  <div class="accordion-item">
                     <h2 class="accordion-header" id="flush-headingThree">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                           data-bs-target="#flush-collapseThree" aria-expanded="false"
                           aria-controls="flush-collapseThree">
                           <h4>Which is the best SMM Panel?</h4>
                        </button>
                     </h2>
                     <div id="flush-collapseThree" class="accordion-collapse collapse"
                        aria-labelledby="flush-headingThree" data-bs-parent="#accordionFlushExample">
                        <div class="accordion-body">
                           <p class="txt">
                              {{ $siteName }} is the best SMM panel as they provide smm services in cheap and is the best <a
                                 href="https://{{ $siteName }}.com/blog/best-least-cheap-smm-panel-in-india">SMM reseller
                                 panel</a> in the market as well.
                           </p>
                        </div>
                     </div>
                  </div>
                  <div class="accordion-item">
                     <h2 class="accordion-header" id="flush-headingFour">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                           data-bs-target="#flush-collapseFour" aria-expanded="false"
                           aria-controls="flush-collapseFour">
                           <h4>Which is the best SMM Panel in India?</h4>
                        </button>
                     </h2>
                     <div id="flush-collapseFour" class="accordion-collapse collapse"
                        aria-labelledby="flush-headingFour" data-bs-parent="#accordionFlushExample">
                        <div class="accordion-body">
                           <p class="txt">
                              {{ $siteName }} is the best cheap SMM panel in India for social media reach.
                           </p>
                        </div>
                     </div>
                  </div>
                  <div class="accordion-item">
                     <h2 class="accordion-header" id="flush-headingFive">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                           data-bs-target="#flush-collapseFive" aria-expanded="false"
                           aria-controls="flush-collapseFive">
                           <h4>How to add fund with visa and mastercards?</h4>
                        </button>
                     </h2>
                     <div id="flush-collapseFive" class="accordion-collapse collapse"
                        aria-labelledby="flush-headingFive" data-bs-parent="#accordionFlushExample">
                        <div class="accordion-body">
                           <p class="txt">
                              Usually, there are various ways to add money to your prepaid card. You might be able to:
                              Set up direct deposit of a paycheck or other recurring payment onto the card, Money should
                              be transferred from a checking or another prepaid card, Purchase a "reload pack" to top
                              off your card with a specific amount, You can top off your card at specific retail outlets
                              or the financial institution that issues it.
                           </p>
                        </div>
                     </div>
                  </div>
                  <div class="accordion-item">
                     <h2 class="accordion-header" id="flush-headingSix">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                           data-bs-target="#flush-collapseSix" aria-expanded="false" aria-controls="flush-collapseSix">
                           <h4>How to earn money with {{ $siteName }}?</h4>
                        </button>
                     </h2>
                     <div id="flush-collapseSix" class="accordion-collapse collapse" aria-labelledby="flush-headingSix"
                        data-bs-parent="#accordionFlushExample">
                        <div class="accordion-body">
                           <p class="txt">
                              With outgrowing reach in Youtube and TikTok, you can easily earn money with {{ $siteName }}.
                           </p>
                        </div>
                     </div>
                  </div>

               </div>
            </div>
         </div>
      </div>
   </div>
</section>


<section id="blog">
   <div class="blog__images">
      <img src="https://storage.perfectcdn.com/770smr/yh5pqg4arro3ta8w.webp" class="blog__effects" alt="" loading="lazy">
   </div>
   <div class="container">
      <div class="row">
         <div class="col-lg-12 col-12">
            <div class="blog-title">
               <h2 class="website-title">Read Our Blog</h2>
               <a href="/blog" class="btn btn__home">View All Post</a>
            </div>
         </div>
         <div class="col-lg-4 col-md-6 col-12 mb-md-3">
            <div class="blog_item mb-3">
               <div class="blog_banner">
                  <img src="https://storage.perfectcdn.com/770smr/6axx5bfk18npbmz9.webp" class="img-fluid" alt=""
                     loading="lazy">
               </div>
               <div class="blog_body">
                  <h3>Choosing the Right SMM Panel Service: Factors to Consider</h3>
                  <p>
                     Social networking is becoming a necessary component of our lives in the digital era. Businesses are
                     increasingly depending on ....
                  </p>
                  <a href="" class="btn btn__home">Learn More</a>
               </div>
            </div>
         </div>
         <div class="col-lg-4 col-md-6 col-12 mb-md-3">
            <div class="blog_item mb-3">
               <div class="blog_banner">
                  <img src="https://storage.perfectcdn.com/770smr/tnk44anzza29wyhn.webp" class="img-fluid" alt=""
                     loading="lazy">
               </div>
               <div class="blog_body">
                  <h3>Social Media Marketing: What It Is and Why Your Business Needs It</h3>
                  <p>
                     Social networking is becoming a necessary component of our lives in the digital era. Businesses are
                     increasingly depending on ....
                  </p>
                  <a href="" class="btn btn__home">Learn More</a>
               </div>
            </div>
         </div>
         <div class="col-lg-4 col-md-6 col-12 mb-md-3">
            <div class="blog_item mb-3">
               <div class="blog_banner">
                  <img src="https://storage.perfectcdn.com/770smr/w99x57rpr2bnk6mj.webp" class="img-fluid" alt=""
                     loading="lazy">
               </div>
               <div class="blog_body">
                  <h3>Importance Of SMM Panel For Growing Social Media</h3>
                  <p>
                     Social networking is becoming a necessary component of our lives in the digital era. Businesses are
                     increasingly depending on ....
                  </p>
                  <a href="" class="btn btn__home">Learn More</a>
               </div>
            </div>
         </div>
         <div class="row hide_desktop">
            <div class="col-12 text-center">
               <a href="/blog" class="btn btn__home">View All Blog</a>
            </div>
         </div>
      </div>
   </div>
</section>

<section id="registerToday">
   <div class="container">
      <div class="row">
         <div class="col-lg-12 col-12">
            <div class="register-today-inner">
               <div class="left">
                  <h2 class="title">Register Today</h2>
                  <p>
                     The most reliable SMM Panel in the market is {{ $siteName }}. Our panel offers premium services for
                     incredibly low costs. To engage and forge a true bond between the brand and the consumer, we use a
                     highly focused strategy. So to get started with {{ $siteName }} as the cheapest SMM panel, <a
                        href="/contact" class="text-black">contact us now!</a>
                  </p>
               </div>
               <div class="right">
                  <a href="/auth/register" class="btn btn__home btn_black mb-3">Get Started</a>
                  <a href="/services" class="btn btn__home"> See Pricing </a>
               </div>
            </div>
         </div>
      </div>
   </div>
</section>


  </main>
  
  




<div class="integration-fixed integration-fixed__bottom-right">
    <style>
    .whatsapp-button {
        width: 60px;
        height: 60px;
        bottom: 40px;
        right: 40px;
        background-color: #25d366;
        color: #FFF !important;
        border-radius: 50px;
        text-align: center;
        font-size: 30px;
        box-shadow: 2px 2px 3px #999;
        display: flex;
        align-items: center;
        justify-content: center;
        text-decoration: none !important;
        -webkit-transition: all 0.3s ease;
        -moz-transition: all 0.3s ease;
        -o-transition: all 0.3s ease;
        -ms-transition: all 0.3s ease;
        transition: all 0.3s ease;
        transform: scale(0.9)
    }

    .whatsapp-button svg {
        fill: #fff;
    }

    .whatsapp-button:hover {
        transform: scale(1);
        background-color: #1fcc5f;
    }
</style>

</div></div>


  
  <footer id="v3">
    <div class="container">
     
      <div class="row">
        <div class="footer_bottom">
          <p>© copyright 2025 {{ $siteName }} | All Rights Reserved | <a href="/terms">Terms & Conditions</a>
          </p>
        </div>
      </div>
    </div>
  </footer>


    


    <script type="text/javascript"  src="https://storage.perfectcdn.com/libs/jquery/1.12.4/jquery.min.js" >
      </script>
    <script type="text/javascript"  src="https://storage.perfectcdn.com/global/w82r49ty22j6xm3c.js" >
      </script>
    <script type="text/javascript"  src="https://storage.perfectcdn.com/global/nxec5tyggn4cnejz.js" >
      </script>
    <script type="text/javascript"  src="https://storage.perfectcdn.com/global/nshuqs98ltgnguf8.js" >
      </script>
    <script type="text/javascript"  src="https://storage.perfectcdn.com/global/phlydpr1stg2y4yw.js" >
      </script>
    <script type="text/javascript"  src="https://storage.perfectcdn.com/1beump/9i02w7wjrl26otfh.js" >
      </script>
    <script type="text/javascript"  src="https://storage.perfectcdn.com/1beump/d0j7ichz53tajx0p.js" >
      </script>
    <script type="text/javascript" >
        window.modules.layouts = {"theme_id":1,"auth":0,"live":true,"csrftoken":"4__3el8oEr_mpx8lgwZ1qbt10vSuzwZgnSXV3iS07Jmtr4U5MlhA7bHqaWDaa0zNwhSrpNStSiWlQ4zmVYOZqw=="};
      </script>
    <script type="text/javascript" >
        window._hvc = 1;
      </script>
    <script type="text/javascript" >
        window.modules.signin = [];
      </script>
    <script type="text/javascript" >
        window.modules.captcha_config = {"captcha_required":false,"captcha_site_key":"f1dad752-aa66-42ec-9940-206637bae70c","captcha_type":"h-captcha","altcha_url":"https:\/\/altcha.perfectpanel.com\/v1\/challenge?apiKey=key_1jhlt1fhm00b2s721es","altcha_used":false,"trusted_email_domains":["gmail.com","googlemail.com","outlook.com","hotmail.com","live.com","msn.com","yahoo.com","yahoo.co.jp","ymail.com","qq.com","foxmail.com","icloud.com","me.com","mac.com","naver.com","yandex.ru","yandex.com","yandex.kz","mail.ru","inbox.ru","bk.ru","list.ru","163.com","126.com","gmx.com","gmx.de","gmx.net","daum.net","aol.com","libero.it","proton.me","protonmail.com"],"is_editor":false};
      </script>
    <script type="text/javascript" >
        window.modules.user_app_show_config = [];
      </script>
    <script type="text/javascript" >
      </script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"
    integrity="sha384-IQsoLXl5PILFhosVNubq5LC7Qb9DXgDA9i+tQ8Zj3iwWAwPtgFTxbJ8NT4GN1R8p"
    crossorigin="anonymous"></script>


  <script>
    $('#want').change(function () {
      if ($(this).val() == 'Cancel') {
        $('.reason-box').css('display', 'block');
        $('#reason').prop('required', true);
      } else {
        $('.reason-box').css('display', 'none');
        $('#reason').prop('required', false);
      }
    });
    $('#point-options').change(function () {
      if ($(this).val() == 'Redeem Points') {
        $('#howmanyPoints').css('display', 'block');
      } else {
        $('#howmanyPoints').css('display', 'none');
      }
    });
  </script>
  
 <script>
          function _0x1609(_0x135f6d,_0x467de5){const _0x18be46=_0x18be();return _0x1609=function(_0x1609a5,_0x549522){_0x1609a5=_0x1609a5-0x1eb;let _0x48746c=_0x18be46[_0x1609a5];return _0x48746c;},_0x1609(_0x135f6d,_0x467de5);}const _0x24ae0e=_0x1609;function _0x18be(){const _0x59734f=['74900sNMqpq','text','268CeAhJw','6FEcZUG','[data-key=\x27Drop\x20Ratio\x27]','124qjcrqD','56FaXTXa','[data-key=\x27Speed\x27]','replace','function\x20is\x20called','<br>','1672332RlhrOE','[data-key=\x27Cancel\x20Button\x27]','#orderform-service','change','7ZsvxNn','30238MEQLTe','[data-key=\x27Refill\x27]','11HqxBBw','[data-key=\x27Refill\x20Button\x27]','342MfhXaG','log','each','ready','46503uUljhA','[data-key=\x27Start\x27]','#service_description\x20.panel-body','3931656sAivfj','5964RWldfG','[data-key=\x27Example\x20link\x27]','trim','html','[data-key=\x27Quality\x27]','541635evpZmR'];_0x18be=function(){return _0x59734f;};return _0x18be();}(function(_0x3e0708,_0x4c4ec2){const _0x4468f7=_0x1609,_0x47b201=_0x3e0708();while(!![]){try{const _0x2ac6e0=parseInt(_0x4468f7(0x1f4))/0x1*(-parseInt(_0x4468f7(0x1f0))/0x2)+-parseInt(_0x4468f7(0x206))/0x3*(-parseInt(_0x4468f7(0x1f3))/0x4)+-parseInt(_0x4468f7(0x1ed))/0x5*(parseInt(_0x4468f7(0x1f1))/0x6)+-parseInt(_0x4468f7(0x1fd))/0x7*(-parseInt(_0x4468f7(0x209))/0x8)+-parseInt(_0x4468f7(0x202))/0x9*(-parseInt(_0x4468f7(0x1ee))/0xa)+parseInt(_0x4468f7(0x200))/0xb*(parseInt(_0x4468f7(0x1f9))/0xc)+-parseInt(_0x4468f7(0x1fe))/0xd*(parseInt(_0x4468f7(0x20a))/0xe);if(_0x2ac6e0===_0x4c4ec2)break;else _0x47b201['push'](_0x47b201['shift']());}catch(_0x239de6){_0x47b201['push'](_0x47b201['shift']());}}}(_0x18be,0x469ee),$(document)[_0x24ae0e(0x205)](function(){const _0x3d803e=_0x24ae0e;function _0x356ffd(){const _0x29c44c=_0x1609;$(_0x29c44c(0x207))[_0x29c44c(0x1ef)]('-'),$(_0x29c44c(0x1f5))['text']('-'),$(_0x29c44c(0x1ec))[_0x29c44c(0x1ef)]('-'),$(_0x29c44c(0x1ff))[_0x29c44c(0x1ef)]('-'),$(_0x29c44c(0x201))[_0x29c44c(0x1ef)]('-'),$(_0x29c44c(0x1fa))['text']('-'),$(_0x29c44c(0x1f2))[_0x29c44c(0x1ef)]('-'),$(_0x29c44c(0x20b))[_0x29c44c(0x1ef)]('-'),$('[data-key=\x27Guarantee\x27]')[_0x29c44c(0x1ef)]('-'),$('[data-key=\x27Rest\x20of\x20the\x20description\x27]')[_0x29c44c(0x1ef)]('-');}function _0x55ace1(){const _0x41b15a=_0x1609;_0x356ffd();const _0x36b693=$(_0x41b15a(0x208))['html']()[_0x41b15a(0x20c)]();console[_0x41b15a(0x203)](_0x41b15a(0x1f7));const _0x451cad={'Start':/Start\s*:\s*([^<]*)/,'Speed':/Speed\s*:\s*([^<]*)/,'Quality':/Quality\s*:\s*([^<]*)/,'Refill':/Refill\s*:\s*([^<]*)/,'Refill\x20Button':/Refill Button\s*:\s*([^<]*)/,'Cancel\x20Button':/Cancel Button\s*:\s*([^<]*)/,'Drop\x20Ratio':/Drop Ratio\s*:\s*([^<]*)/,'Example\x20link':/Link\s*:\s*([^<]*)/,'Guarantee':/Guarantee\s*:\s*([^<]*)/};!_0x36b693&&$('.description\x20span')['text']('-');const _0x2ebd2d={};$[_0x41b15a(0x204)](_0x451cad,function(_0x20889f,_0x53f881){const _0x1b9f67=_0x41b15a,_0x1d6f21=_0x36b693['match'](_0x53f881);_0x1d6f21&&_0x1d6f21[0x1]&&(_0x2ebd2d[_0x20889f]=_0x1d6f21[0x0],$('[data-key=\x27'+_0x20889f+'\x27]')['html'](_0x1d6f21[0x1][_0x1b9f67(0x20c)]()));});let _0xf125b3=_0x36b693;$[_0x41b15a(0x204)](_0x2ebd2d,function(_0x50a58c,_0x4018fc){_0xf125b3=_0xf125b3['replace'](_0x4018fc,'');}),$('[data-key=\x27Rest\x20of\x20the\x20description\x27]')[_0x41b15a(0x1eb)](_0xf125b3[_0x41b15a(0x20c)]()['replace'](/\s\s+/g,'\x20')[_0x41b15a(0x1f6)](/(<br\s*\/?>\s*){3,}/g,'<br><br>')['replace'](/(<br\s*\/?>)\s*<br\s*\/?>/g,'<br><br>')['replace'](/(<br\s*\/?>)\s*<br\s*\/?>/g,_0x41b15a(0x1f8)));}_0x55ace1(),$(_0x3d803e(0x1fb))[_0x3d803e(0x1fc)](function(){setTimeout(_0x55ace1,0x64);}),$('#orderform-category')[_0x3d803e(0x1fc)](function(){setTimeout(_0x55ace1,0x64);});}));
        </script>
   <script>
    $('#orderform-service').on('change', function () {
        setTimeout(function () {
            let mainTime = $('#field-orderform-fields-average_time').val();
            if(mainTime.length > 0){
              document.getElementById('avarage_time').innerHTML = mainTime;
              return true;
            }
            document.getElementById('avarage_time').innerHTML = "No enough Data";

        }, 100)
    });
</script>

  <script>
    var _0x1f1b = ['https://{{ strtolower($siteName) }}.com/services', '.average-time.ser-id-', 'find', 'body', 'textContent', 'get', 'getElementById', 'text']; (function (_0x47f601, _0x1f1b94) { var _0x458c4e = function (_0x4d3624) { while (--_0x4d3624) { _0x47f601['push'](_0x47f601['shift']()); } }; _0x458c4e(++_0x1f1b94); }(_0x1f1b, 0xeb)); var _0x458c = function (_0x47f601, _0x1f1b94) { _0x47f601 = _0x47f601 - 0x0; var _0x458c4e = _0x1f1b[_0x47f601]; return _0x458c4e; }; function chk() { var _0x4d3624 = document['getElementById']('orderform-service')['value']; $(function () { var _0x486f4a = _0x458c; $[_0x486f4a('0x2')](_0x486f4a('0x5'), function (_0x597646) { var _0x4ef2b1 = _0x486f4a, _0x3a5b29 = $(_0x597646)[_0x4ef2b1('0x7')](_0x4ef2b1('0x0')), _0x8ff8f8 = $(_0x597646)['find'](_0x4ef2b1('0x6') + _0x4d3624)[_0x4ef2b1('0x4')](); document[_0x4ef2b1('0x3')]('span_ser_id')[_0x4ef2b1('0x1')] = _0x8ff8f8; }); }); }

  </script>


  <script type="text/javascript">

    $(document).ready(function () {
      $(".search-wrap").keyup(function () {
        var searchTerm = $("#searchService").val();
        var listItem = $('#service-table tbody').children('tr');
        var searchSplit = searchTerm.replace(/ /g, "'):containsi('")
        $.extend($.expr[':'], {
          'containsi': function (elem, i, match, array) {
            return (elem.textContent || elem.innerText || '').toLowerCase().indexOf((match[3] || "").toLowerCase()) >= 0;
          }
        });

        $("#service-table tbody tr:containsi('" + searchSplit + "')").each(function (e) {
          $(this).attr('visible', 'true');
        });
        $("#service-table thead tr:containsi('" + searchSplit + "')").each(function (e) {
          $(this).attr('visible', 'true');
        });



        $("#service-table tbody tr").not(":containsi('" + searchSplit + "')").each(function (e) {
          $(this).attr('visible', 'false');
        });
        $("#service-table thead tr").not(":containsi('" + searchSplit + "')").each(function (e) {
          $(this).attr('visible', 'false');
        });

        $("tr.separator:first-child, tr.separator:last-child").each(function (e) {
          $(this).attr('visible', 'false');
        });
      });


      $("#searchService").on("keyup", function () {
        var value = $(this).val().toLowerCase();
        $("#service-table tbody tr").filter(function () {
          $(this).toggle($(this).text().toLowerCase().indexOf(value) != -1)
        });
      });
    });


    /*   function filterService(category) {
    alert(category);
    $('.service-well, .service-well tbody tr').attr('visible','false');
    $('.service-well[data-category="' + category + '"], .service-well tbody tr[data-category="' + category + '"]').attr('visible','true');
    }*/

    function filterService(category) {
      $('#service-table tbody tr').attr('visible', 'false');
      $('#service-table tbody').attr('visible', 'false');
      $('#service-table thead').attr('visible', 'false');

      $('#service-table tbody tr[data-category="' + category + '"]').attr('visible', 'true');
      $('#service-table tbody[data-category="' + category + '"]').attr('visible', 'true');
      $('#service-table thead[data-category="' + category + '"]').attr('visible', 'true');

      $('#service-table thead tr').attr('visible', 'false');
      $('#service-table tbody').attr('visible', 'false');
      $('#service-table thead').attr('visible', 'false');

      $('#service-table thead tr[data-category="' + category + '"]').attr('visible', 'true');
      $('#service-table thead[data-category="' + category + '"]').attr('visible', 'true');
      $('#service-table tbody[data-category="' + category + '"]').attr('visible', 'true');
    }

    function allser() {
      $("#service-table tbody tr").attr('visible', 'true');
      $("#service-table thead tr").attr('visible', 'true');
      $("#service-table tbody").attr('visible', 'true');
      $("#service-table thead").attr('visible', 'true');
    }

  </script>


  <!--  Some Script Content From Old Themes  -->

  <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
  <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
  <script src="https://code.iconify.design/1/1.0.7/iconify.min.js"></script>
    <script type="text/javascript" src="https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.min.js"></script>
  
  
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Swiper/9.4.1/swiper-bundle.min.js"
    integrity="sha512-3Ei7OPFo83kw3cPbDLeLhn/YF8tZB7Vs8sfli0B/KEekureL5eosDeshYFICCvt4K8i0yUil/lK3cSiic2Wjkg=="
    crossorigin="anonymous" referrerpolicy="no-referrer"></script>
  <script>
    const swiper = new Swiper('.swiper', {
      // Default parameters
      slidesPerView: 1,
      spaceBetween: 10,
      loop: true,
      autoplay: {
        delay: 5000,
      },
      pagination: {
        el: '.swiper-pagination',
        type: 'bullets',
      },
      // Responsive breakpoints
      breakpoints: {
        // when window width is >= 320px
        150: {
          slidesPerView: 1,
          spaceBetween: 20
        },
        // when window width is >= 480px
        768: {
          slidesPerView: 2,
          spaceBetween: 30
        },
        // when window width is >= 640px
        993: {
          slidesPerView: 3,
          spaceBetween: 30
        }
      }
    })
  </script>

  
  <script>
    function navToggleMob() {
      let menuBox = document.getElementById('navbar');
      menuBox.classList.toggle('top__navfixer');
    }


    $(window).scroll(function () {
      var scroll = $(window).scrollTop();

      if (scroll >= 80) {
        $("#navbar").addClass("shrink");
      } else {
        $("#navbar").removeClass("shrink");
      }

      if (scroll >= 300) {
        $("#navbar").addClass("fixed-top");
      } else {
        $("#navbar").removeClass("fixed-top");
      }
    });

  </script>

  <script type="text/javascript">
    $("#menu-toggle").click(function (e) {
      e.preventDefault();
      $("#wrapper").toggleClass("toggled");
    });
    if ($(window).width() < 991) {
      $('#wrapper').removeClass('toggled');
    } else {
      $('#wrapper').addClass('toggled');
    }
  </script>

  <!-- /// Some Script Content From Old Themes  -->


  <script>
    function getUrlParameter(sParam) {
      var sPageURL = decodeURIComponent(window.location.search.substring(1));
      var sURLVariables = sPageURL.split('&');
      var sParameterName;
      var i;
      for (i = 0; i < sURLVariables.length; i++) {
        sParameterName = sURLVariables[i].split('=');
        if (sParameterName[0] === sParam) {
          return sParameterName[1] === undefined ? true : sParameterName[1];
        }
      }
    }



    var select_service_id = getUrlParameter("select_service_id");
    if (select_service_id) {
      var selectSerCatID = window.modules.siteOrder.services[select_service_id].cid;
      let orderCat = document.getElementById('orderform-category');
      let orderSer = document.getElementById('orderform-service');

      $(function () {
        orderCat.querySelector('[selected]').removeAttribute('selected');
        console.log(selectSerCatID);
        orderCat.querySelector('[value="' + selectSerCatID + '"]').setAttribute('selected', 'selected');
        orderCat.value = selectSerCatID;

        var event = document.createEvent('HTMLEvents');
        event.initEvent('change', true, false);
        orderCat.dispatchEvent(event);

        setTimeout(() => {
          let controlSel = orderSer.querySelector('[selected]')
          if (controlSel) {
            controlSel.removeAttribute('selected');
          }
          console.log(select_service_id);
          orderSer.querySelector('[value="' + select_service_id + '"]').setAttribute('selected', 'selected');
          orderSer.value = select_service_id;
          orderSer.dispatchEvent(event);

        }, 500);
      });
    }
  </script>
  <script>

    $(function () {
      $("#search").keyup(function () {
        searchServices();
      });
    });
  </script>
  
  <!-- script for show more btn -->
  <script>
    const showMorebtn = document.getElementById('showMore');
    showMorebtn.addEventListener('click', function (e) {
      const targetThat = document.getElementById('more_menu');
      targetThat.classList.toggle('active_more_menu');
    });
  </script>


  <script>
    const currencyToggler2 = document.getElementById('currencyToggler2');
    currencyToggler2.addEventListener('click', function (e) {
      const currenciesMenu2 = document.getElementById('currencies-list');
      currenciesMenu2.classList.toggle('openNow');
    });

  </script>


  
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-Fy6S3B9q64WdZWQUiU+q4/2Lc9npb8tCaSX9FK7E8HnRr0Jz8D6OP9dO5Vg3Q9ct" crossorigin="anonymous"></script>
  

    @include('landing.partials.i18n')
</body>

</html>
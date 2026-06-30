<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Memuat...</title>
  <style>
    @font-face {
      font-family: "eFootball-Stencil";
      src: url("../assets/font/eFootballStencil-Regular.ttf");
    }

    @font-face {
      font-family: "eFootball-Bold";
      src: url("../assets/font/eFootballSans-Bold.ttf");
    }

    @font-face {
      font-family: "eFootball-Regular";
      src: url("../assets/font/eFootballSans-Regular.ttf");
    }

    body,
    html {
      margin: 0;
      padding: 0;
      overflow: hidden;
    }

    .video-bg {
      position: fixed;
      top: 0;
      left: 0;
      width: 100vw;
      height: 100vh;
      object-fit: cover;
      z-index: -1;
      mix-blend-mode: lighten;
    }

    .text-overlay {
      position: absolute;
      bottom: 25%;
      width: 100%;
      text-align: center;
      font-family: 'eFootball-Stencil';
      font-size: 2rem;
      color: #fff;
      text-shadow: 2px 2px 4px #000;
      animation: fadeInOut 3s ease-in-out infinite;
    }

    @keyframes fadeInOut {

      0%,
      100% {
        opacity: 0;
      }

      50% {
        opacity: 1;
      }
    }
  </style>
</head>

<body>
  <video autoplay muted loop class="video-bg">
    <source src="../assets/video/loading-animation.mp4" type="video/mp4">
  </video>

  <div class="text-overlay">Memuat inventori...</div>

  <script>
    setTimeout(() => {
      window.location.href = "../pages/dashboard.php"; 
    }, 3000);
  </script>
</body>

</html>
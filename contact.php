<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Contact - Virtual Queuing System</title>
<style>
  @import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700&display=swap');

  body {
    margin: 0;
    font-family: 'Montserrat', sans-serif;
    background: url('https://images.unsplash.com/photo-1506744038136-46273834b3fb?auto=format&fit=crop&w=1470&q=80') no-repeat center center fixed;
    background-size: cover;
    color: #333;
    line-height: 1.6;
  }
  .overlay {
    background-color: rgba(255, 255, 255, 0.95);
    min-height: 100vh;
    padding: 40px 20px;
  }
  h1, h2 {
    color: #007BFF;
    margin-bottom: 15px;
  }
  h1 {
    font-weight: 700;
    text-align: center;
    margin-bottom: 40px;
  }
  section {
    max-width: 900px;
    margin: 40px auto;
    padding: 30px 40px;
    background: #fff;
    border-radius: 15px;
    box-shadow: 0 8px 24px rgba(0,0,0,0.1);
  }
  p.contact-info {
    font-size: 1.1rem;
    color: #555;
    margin-bottom: 15px;
  }
  p.contact-info strong {
    color: #007BFF;
  }
  /* Responsive */
  @media (max-width: 600px) {
    section {
      margin: 20px 10px;
      padding: 20px;
    }
    p.contact-info {
      font-size: 1rem;
    }
  }
</style>
</head>
<body>
  <div class="overlay">
    <h1>Virtual Queuing System</h1>

    <section id="contact">
      <h2>Contact</h2>
      <p class="contact-info"><strong>Email:</strong> support@virtualqueue.com</p>
      <p class="contact-info"><strong>Phone:</strong> +1 (555) 123-4567</p>
      <p class="contact-info"><strong>Address:</strong> 123 Virtual Queue Street, Tech City, Country</p>
      <p class="contact-info">Connect with us on social media: Facebook | Twitter | LinkedIn</p>
    </section>
  </div>
</body>
</html>

  <template>
    <main>
      <section class="contact-section section">
        <div class="container contact-container">
          <div class="contact-map">
            <h2 class="h2">Vị trí của chúng tôi</h2>
            <iframe
              src="https://www.google.com/maps/embed?pb=!1m14!1m8!1m3!1d582.4798973769348!2d106.62593440798723!3d10.853943123377373!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x31752a20d8555e69%3A0x743b1e9558fb89e0!2sQTSC%209%20Building!5e0!3m2!1svi!2s!4v1750005476686!5m2!1svi!2s"
              width="100%"
              height="400"
              style="border:0;"
              allowfullscreen=""
              loading="lazy"
              referrerpolicy="no-referrer-when-downgrade"
            ></iframe>
          </div>
          <div class="contact-details">
            <div class="contact-info">
              <h2 class="h2">Liên hệ với chúng tôi</h2>
              <ul class="contact-info-list">
                <li class="contact-info-item">
                  <ion-icon name="location-outline"></ion-icon>
                  <address>Đ. Số 3, Tân Hưng Thuận, Quận 12, Hồ Chí Minh, Việt Nam</address>
                </li>
                <li class="contact-info-item">
                  <ion-icon name="mail-outline"></ion-icon>
                  <a href="mailto:phath321@gmail.com">phath321@gmail.com</a>
                </li>
                <li class="contact-info-item">
                  <ion-icon name="call-outline"></ion-icon>
                  <a href="tel:+84987654321">+84 987654321</a>
                </li>
              </ul>
            </div>
            <div class="contact-form">
              <h2 class="h2">Gửi tin nhắn cho chúng tôi</h2>
              
              <!-- Thông báo -->
              <div v-if="notification.show" :class="notification.type === 'success' ? 'success-message' : 'error-message'">
                {{ notification.message }}
              </div>

              <form @submit.prevent="submitForm">
                <div class="form-group">
                  <label for="name">Họ và tên</label>
                  <input
                    type="text"
                    id="name"
                    v-model="form.name"
                    required
                    placeholder="Nhập tên của bạn"
                    :disabled="loading"
                  />
                </div>
                <div class="form-group">
                  <label for="email">Địa chỉ Email</label>
                  <input
                    type="email"
                    id="email"
                    v-model="form.email"
                    required
                    placeholder="Nhập email của bạn"
                    :disabled="loading"
                  />
                </div>
                <div class="form-group">
                  <label for="phone">Số điện thoại</label>
                  <input
                    type="tel"
                    id="phone"
                    v-model="form.phone"
                    placeholder="Nhập số điện thoại (tùy chọn)"
                    :disabled="loading"
                  />
                </div>
                <div class="form-group">
                  <label for="subject">Chủ đề</label>
                  <input
                    type="text"
                    id="subject"
                    v-model="form.subject"
                    required
                    placeholder="Chủ đề tin nhắn"
                    :disabled="loading"
                  />
                </div>
                <div class="form-group">
                  <label for="message">Lời nhắn</label>
                  <textarea
                    id="message"
                    v-model="form.message"
                    required
                    placeholder="Điền tin nhắn của bạn"
                    :disabled="loading"
                  ></textarea>
                </div>
                <button type="submit" class="btn btn-primary" :disabled="loading">
                  {{ loading ? 'Đang gửi...' : 'Gửi tin nhắn' }}
                </button>
              </form>
            </div>
          </div>
        </div>
      </section>
    </main>
  </template>

  <script>
  import axios from 'axios'

  export default {
    name: 'ContactPage',
    data() {
      return {
        form: {
          name: '',
          email: '',
          phone: '',
          subject: '',
          message: ''
        },
        loading: false,
        notification: {
          show: false,
          type: 'success',
          message: ''
        }
      }
    },
    methods: {
      showNotification(type, message) {
        this.notification.show = true
        this.notification.type = type
        this.notification.message = message
        
        setTimeout(() => {
          this.notification.show = false
        }, 5000)
      },

      resetForm() {
        this.form = {
          name: '',
          email: '',
          phone: '',
          subject: '',
          message: ''
        }
      },

      async sendContactEmail() {
        try {
          const emailData = {
            name: this.form.name,
            email: this.form.email,
            phone: this.form.phone || null,
            subject: this.form.subject || 'Liên hệ từ website',
            message: this.form.message
          }

          // Tạo axios instance với baseURL đúng
          const api = axios.create({
            baseURL: 'http://localhost:8000/api',
            timeout: 10000
          })

          const response = await api.post('/contact/send', emailData)
          return response.data

        } catch (error) {
          console.error('Error sending email:', error)
          throw error
        }
      },

      sendViaMailto() {
        const subject = encodeURIComponent(`Liên hệ từ ${this.form.name} - F3 Sneaker`)
        const body = encodeURIComponent(`
  Họ và tên: ${this.form.name}
  Email: ${this.form.email}
  Thời gian: ${new Date().toLocaleString('vi-VN')}

  Tin nhắn:
  ${this.form.message}
        `)
        
        const mailtoUrl = `mailto:lovesan2704@gmail.com?subject=${subject}&body=${body}`
        window.open(mailtoUrl, '_blank')
      },

      // Giải pháp thay thế: Lưu vào localStorage để admin có thể xem
      saveToLocalStorage() {
        const contactMessages = JSON.parse(localStorage.getItem('contactMessages') || '[]')
        const newMessage = {
          id: Date.now(),
          name: this.form.name,
          email: this.form.email,
          message: this.form.message,
          timestamp: new Date().toISOString(),
          status: 'unread'
        }
        
        contactMessages.unshift(newMessage)
        localStorage.setItem('contactMessages', JSON.stringify(contactMessages))
      },

      async submitForm() {
        if (!this.form.name || !this.form.email || !this.form.subject || !this.form.message) {
          this.showNotification('error', 'Vui lòng điền đầy đủ thông tin bắt buộc!')
          return
        }

        this.loading = true

        try {
          const result = await this.sendContactEmail()
          
          if (result.success) {
            this.showNotification('success', result.message || 'Tin nhắn đã được gửi thành công! Chúng tôi sẽ phản hồi sớm nhất có thể.')
            this.resetForm()
          } else {
            this.showNotification('error', result.message || 'Có lỗi xảy ra khi gửi tin nhắn.')
          }
        } catch (error) {
          if (error.response?.status === 429) {
            this.showNotification('error', 'Bạn đã gửi quá nhiều tin nhắn. Vui lòng thử lại sau 1 giờ.')
          } else if (error.response?.data?.message) {
            this.showNotification('error', error.response.data.message)
          } else {
            this.showNotification('error', 'Có lỗi xảy ra khi gửi tin nhắn. Vui lòng thử lại sau!')
          }
        } finally {
          this.loading = false
        }
      }
    }
  }
  </script>

  <style scoped>
  .contact-section {
    background: var(--cultured);
  }

  .contact-container {
    display: grid;
    gap: 40px;
  }

  .contact-map .h2 {
    margin-bottom: 20px;
  }

  .contact-map iframe {
    width: 100%;
    height: 400px;
    border: 1px solid var(--gainsboro);
    border-radius: 4px;
  }

  .contact-details {
    display: flex;
    flex-direction: column;
    gap: 40px;
  }

  .contact-info .h2 {
    margin-bottom: 20px;
  }

  .contact-info-list {
    display: grid;
    gap: 20px;
  }

  .contact-info-item {
    display: flex;
    align-items: flex-start;
    gap: 15px;
  }

  .contact-info-item ion-icon {
    font-size: 24px;
    color: var(--bittersweet);
    --ionicon-stroke-width: 40px;
  }

  .contact-info-item address,
  .contact-info-item a {
    color: var(--onyx);
    font-family: var(--ff-roboto);
    font-size: var(--fs-7);
  }

  .contact-info-item a:is(:hover, :focus) {
    color: var(--bittersweet);
  }

  .contact-form .h2 {
    margin-bottom: 20px;
  }

  .contact-form form {
    display: grid;
    gap: 15px;
  }

  .form-group {
    display: grid;
    gap: 10px;
  }

  .form-group label {
    color: var(--rich-black-fogra-29);
    font-family: var(--ff-roboto);
    font-size: var(--fs-7);
    font-weight: var(--fw-500);
  }

  .form-group input,
  .form-group textarea {
    background: var(--white);
    border: 1px solid var(--gainsboro);
    padding: 12px 15px;
    font-size: var(--fs-7);
    color: var(--onyx);
    transition: var(--transition-1);
  }

  .form-group textarea {
    resize: vertical;
    min-height: 100px;
  }

  .form-group input:focus,
  .form-group textarea:focus {
    border-color: var(--bittersweet);
    outline: none;
  }

  .btn.btn-primary {
    background: var(--bittersweet);
    color: var(--white);
    padding: 14px;
    border: 1px solid transparent;
    border-radius: 6px;
    font-size: var(--fs-7);
    font-weight: var(--fw-500);
    cursor: pointer;
    transition: background 0.3s ease;
    display: flex;
    justify-content: center;
    align-items: center;
  }

  .btn.btn-primary:hover {
    color: rgb(255, 110, 97);
    background: none;
    border: 1px solid rgb(255, 110, 97);
  }

  .btn.btn-primary:disabled {
    opacity: 0.6;
    cursor: not-allowed;
  }

  /* Thông báo */
  .success-message {
    background: #d4edda;
    color: #155724;
    padding: 10px 15px;
    border: 1px solid #c3e6cb;
    border-radius: 4px;
    margin-bottom: 15px;
  }

  .error-message {
    background: #f8d7da;
    color: #721c24;
    padding: 10px 15px;
    border: 1px solid #f5c6cb;
    border-radius: 4px;
    margin-bottom: 15px;
  }

  @media (min-width: 575px) {
    :root {
      --fs-1: 4rem;
    }

    .container {
      max-width: 650px;
      margin-inline: auto;
    }

    .contact-container {
      grid-template-columns: 1fr 1fr;
      gap: 30px;
    }
  }

  @media (min-width: 768px) {
    :root {
      --fs-2: 3rem;
    }

    .container {
      max-width: 720px;
    }

    .contact-container {
      gap: 50px;
    }
  }

  @media (min-width: 992px) {
    :root {
      --fs-3: 2.4rem;
    }

    .container {
      max-width: 970px;
    }
  }

  @media (min-width: 1200px) {
    :root {
      --fs-1: 5rem;
      --fs-2: 3.6rem;
    }

    .container {
      max-width: 1280px;
    }

    .contact-map iframe {
      height: 500px;
    }
  }
  </style>
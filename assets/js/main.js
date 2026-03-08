function openModal(id) {
	document.getElementById(id).style.display = 'block'
}

function closeModal(id) {
	document.getElementById(id).style.display = 'none'
}

function switchModals(closeId, openId) {
	closeModal(closeId)
	openModal(openId)
}
function validateRegistrationForm() {
	const login = document.getElementById('register_login').value
	const password = document.getElementById('register_password').value
	const confirm = document.getElementById('register_repeat_pass').value
	const email = document.getElementById('register_email').value
	const fullName = document.getElementById('register_user_name').value

	let errors = []

	// Проверка логина
	if (login.length < 5) {
		errors.push('Логин должен содержать не менее 5 символов')
	}
	if (!/^[a-zA-Z0-9_]+$/.test(login)) {
		errors.push(
			'Логин может содержать только буквы, цифры и знак подчеркивания'
		)
	}

	// Проверка пароля
	if (password.length < 8) {
		errors.push('Пароль должен содержать не менее 8 символов')
	}
	if (!/[A-Z]/.test(password)) {
		errors.push('Пароль должен содержать хотя бы одну заглавную букву')
	}
	if (!/[a-z]/.test(password)) {
		errors.push('Пароль должен содержать хотя бы одну строчную букву')
	}
	if (!/[0-9]/.test(password)) {
		errors.push('Пароль должен содержать хотя бы одну цифру')
	}
	if (password !== confirm) {
		errors.push('Пароли не совпадают')
	}

	// Проверка email
	if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
		errors.push('Введите корректный email')
	}

	// Проверка ФИО
	if (fullName.length < 3) {
		errors.push('ФИО должно содержать не менее 3 символов')
	}
	if (fullName.length > 100) {
		errors.push('ФИО не должно превышать 100 символов')
	}

	return errors
}

// Валидация формы входа
function validateLoginForm() {
	const login = document.getElementById('login_login').value
	const password = document.getElementById('login_password').value

	let errors = []

	if (login.trim() === '') {
		errors.push('Введите логин или email')
	}
	if (password === '') {
		errors.push('Введите пароль')
	}

	return errors
}

// Валидация формы сброса пароля
function validateResetForm() {
	const login = document.getElementById('reset_login').value

	if (login.trim() === '') {
		return ['Введите логин или email']
	}
	return []
}

// Блокировка ввода опасных символов в реальном времени
document
	.querySelectorAll('input[type="text"], input[type="email"]')
	.forEach(input => {
		input.addEventListener('keypress', function (e) {
			if (
				this.id === 'register_login' ||
				this.id === 'login_login' ||
				this.id === 'reset_login'
			) {
				// Разрешаем только буквы, цифры, @ и . для логина
				const allowedChars = /[a-zA-Z0-9@._-]/
				if (!allowedChars.test(e.key)) {
					e.preventDefault()
				}
			}
		})
	})
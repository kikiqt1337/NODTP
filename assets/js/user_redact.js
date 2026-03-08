document.addEventListener('DOMContentLoaded', () => {
	// Используем делегирование событий для обработки всех кнопок внутри tbody
	const tbody = document.querySelector('tbody')

	// Обработка "Редактировать"
	tbody.addEventListener('click', e => {
		if (e.target.classList.contains('edit-btn')) {
			const row = e.target.closest('tr')
			// Переключение на режим редактирования
			row.querySelector('.view-mode').style.display = 'none'
			row.querySelector('.edit-mode').style.display = ''
			row.querySelector('.edit-btn').style.display = 'none'
			row.querySelector('.save-btn').style.display = ''
			row.querySelector('.cancel-btn').style.display = ''
		}
	})

	// Обработка "Отмена"
	tbody.addEventListener('click', e => {
		if (e.target.classList.contains('cancel-btn')) {
			const row = e.target.closest('tr')
			// Возврат в режим просмотра
			row.querySelector('.view-mode').style.display = ''
			row.querySelector('.edit-mode').style.display = 'none'
			row.querySelector('.edit-btn').style.display = ''
			row.querySelector('.save-btn').style.display = 'none'
			row.querySelector('.cancel-btn').style.display = 'none'
		}
	})

	// Обработка "Сохранить"
	tbody.addEventListener('click', e => {
		if (e.target.classList.contains('save-btn')) {
			const row = e.target.closest('tr')
			const userId = row.getAttribute('data-id')

			const login = row.querySelector('.edit-login').value
			const email = row.querySelector('.edit-email').value
			const fullName = row.querySelector('.edit-fullname').value

			// Отправка данных на сервер
			fetch('update_user.php', {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
				},
				body: JSON.stringify({
					user_id: userId,
					login: login,
					email: email,
					full_name: fullName,
				}),
			})
				.then(res => res.json())
				.then(data => {
					if (data.success) {
						// Обновляем отображение
						row.querySelector('.view-login').textContent = login
						row.querySelector('.view-email').textContent = email
						row.querySelector('.view-fullname').textContent = fullName

						// Возвращаем в режим просмотра
						row.querySelector('.view-mode').style.display = ''
						row.querySelector('.edit-mode').style.display = 'none'
						row.querySelector('.edit-btn').style.display = ''
						row.querySelector('.save-btn').style.display = 'none'
						row.querySelector('.cancel-btn').style.display = 'none'
					} else {
						alert('Ошибка при обновлении: ' + data.message)
					}
				})
				.catch(error => {
					alert('Ошибка сети')
					console.error(error)
				})
		}
	})
})

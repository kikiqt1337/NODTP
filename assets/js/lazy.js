document.addEventListener('DOMContentLoaded', function () {
	const lazyImages = document.querySelectorAll('img[data-src]')

	const imageObserver = new IntersectionObserver(function (entries, observer) {
		entries.forEach(function (entry) {
			if (entry.isIntersecting) {
				const img = entry.target
				img.src = img.dataset.src
				img.removeAttribute('data-src')
				imageObserver.unobserve(img)
			}
		})
	})

	lazyImages.forEach(function (img) {
		imageObserver.observe(img)
	})
})


let currentPage = 1
let loading = false
let hasMore = true

function loadMoreComplaints() {
	if (loading || !hasMore) return

	loading = true
	document.getElementById('loader').style.display = 'block'

	fetch(`api.php?action=get_complaints&page=${currentPage + 1}&limit=10`)
		.then(response => response.json())
		.then(data => {
			if (data.success) {
				renderComplaints(data.complaints)
				currentPage++
				hasMore = data.has_more
			}
			loading = false
			document.getElementById('loader').style.display = 'none'
		})
		.catch(() => {
			loading = false
			document.getElementById('loader').style.display = 'none'
		})
}


window.addEventListener('scroll', function () {
	if (
		window.innerHeight + window.scrollY >=
		document.body.offsetHeight - 1000
	) {
		loadMoreComplaints()
	}
})

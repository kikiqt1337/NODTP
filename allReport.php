<?php
    require_once("header.php");
    include "db.php";
    try {
        $stmt = $pdo->query("SELECT * FROM complaints ORDER BY created_at DESC");
        $complaints = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $complaints = [];
    }
?>
<!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Все нарушения</title>
        <style>
            complaints-list {
            display: flex;
            flex-direction: column;
            gap: 25px; 
            }
            .row {
                    display: flex;
                    flex-wrap: wrap;
                    gap: 20px; /* промежутки между парами */
                    margin-bottom: 10px;
                }

                .field-container {
                    flex: 1 1 250px; /* увеличенная минимальная ширина */
                    min-width: 250px;
                }
                strong{
                    margin-right: 10px;
                }
                .field-container p {
                    white-space: nowrap; /* запрет переноса */
                    overflow: hidden;
                    text-overflow: ellipsis; /* многоточие, если не помещается */
                    font-size: 16px;
                ; /* можно оставить или изменить, чтобы было читаемо */
                }
            .complaint-item {
                border: 1px solid #ddd;
                padding: 20px;
                border-radius: 10px;
                background-color: #fff;
                box-shadow: 0 4px 8px rgba(0,0,0,0.05);
                transition: box-shadow 0.3s ease;
            }

            .complaint-item:hover {
                box-shadow: 0 8px 16px rgba(0,0,0,0.1);
            }

            .complaint-flex {
                display: flex;
                align-items: flex-start;
                gap: 20px;
            }

            .complaint-photo {
                flex: 0 0 auto;
                width: 350px; /* увеличили ширину фото */
            }

            .complaint-photo img {
                max-width: 350px;
                height: auto;
                border: 2px solid #ccc;
                border-radius: 8px;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
                transition: transform 0.3s;
            }

            /* Сделаем фото чуть больше при наведении */
            .complaint-photo img:hover {
                transform: scale(1.05);
            }

            .complaint-info {
                flex: 1;
                font-size: 16px;
                line-height: 1.6;
            }

            /* Заголовки */
            .complaint-info h3 {
                font-size: 24px;
                margin-bottom: 10px;
                color: #2c3e50;
            }

            /* Параграфы с жирным */
            .complaint-info p {
                margin-bottom: 8px;
                font-size: 16px;
            }

            /* Подписи */
            .complaint-info p strong {
                display: inline-block;
                width: 150px;
                font-weight: bold;
                color: #34495e;
            }

            /* Маленький текст о дате */
            small {
                font-size: 14px;
                color: #777;
            }

            /* Цвет для placeholder фото */
            .placeholder-img {
                display: flex;
                align-items: center;
                justify-content: center;
                width: 350px;
                height: auto;
                padding: 10px;
                background-color: #eee;
                border: 2px dashed #ccc;
                border-radius: 8px;
                color: #999;
                font-size: 14px;
                text-align: center;
            }
        </style>
    </head>
    <body>
        <?php if (count($complaints) > 0): ?>
            <div class="complaints-list">
                <?php foreach ($complaints as $complaint): ?>
                    <div class="complaint-item">
                        <div class="complaint-flex">
                            <?php if (!empty($complaint['photo'])): ?>
                                <div class="complaint-photo">
                                    <a href="<?php echo htmlspecialchars($complaint['photo']); ?>" target="_blank">
                                        <img src="<?php echo htmlspecialchars($complaint['photo']); ?>" alt="Фото жалобы">
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="placeholder-img">
                                    Нет фото
                                </div>
                            <?php endif; ?>
                            <div class="complaint-info">
                                <h3>Жалоба №<?php echo htmlspecialchars($complaint['complaint_id']); ?></h3>
                                <p><strong>Тема:</strong> <?php echo htmlspecialchars($complaint['complaint_topic']); ?></p>
                                <p><strong>Тип:</strong> <?php echo htmlspecialchars($complaint['complaint_type']); ?></p>
                                <div class="row">
                                    <div class="field-container">
                                        <p><strong>Место нарушения:</strong> <?php echo htmlspecialchars($complaint['violation_location']); ?></p>
                                    </div>
                                    <div class="field-container">
                                        <p><strong>Дата нарушения:</strong> <?php echo htmlspecialchars($complaint['violation_date']); ?></p>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="field-container">
                                        <p><strong>Время нарушения:</strong> <?php echo htmlspecialchars($complaint['violation_time']); ?></p>
                                    </div>
                                    <?php if (!empty($complaint['car_number'])): ?>
                                        <div class="field-container">
                                            <p><strong>Номер автомобиля:</strong> <?php echo htmlspecialchars($complaint['car_number']); ?></p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <p><strong>Описание:</strong> <?php echo htmlspecialchars($complaint['violation_description']); ?></p>
                                <p><strong>Статус:</strong> <?php echo htmlspecialchars($complaint['status']); ?></p>
                                <p><small>Подана: <?php echo htmlspecialchars($complaint['created_at']); ?></small></p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p>Нет нарушений для отображения.</p>
        <?php endif; ?>
    </body>
</html>
<?php
    require_once('footer.php');
?>
USE tomato_guide;

ALTER TABLE images
  ADD COLUMN symptom_id INT UNSIGNED NULL AFTER pest_id,
  ADD KEY idx_images_symptom (symptom_id),
  ADD CONSTRAINT fk_images_symptom
    FOREIGN KEY (symptom_id) REFERENCES symptoms(id) ON DELETE CASCADE;

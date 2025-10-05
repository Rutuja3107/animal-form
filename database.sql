-- SQL script to create database and animals table
-- Run this in MySQL (e.g., via phpMyAdmin or mysql CLI)

-- Create database (change name if desired)
CREATE DATABASE IF NOT EXISTS animal_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE animal_db;

-- Drop existing table if you want a clean slate
-- DROP TABLE IF EXISTS animals;

-- Animals table
CREATE TABLE IF NOT EXISTS animals (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  category ENUM('herbivores','omnivores','carnivores') NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  description TEXT NOT NULL,
  life_expectancy ENUM('0-1 year','1-5 years','5-10 years','10+ years') NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Useful index for sorting/filtering
CREATE INDEX idx_animals_category ON animals (category);
CREATE INDEX idx_animals_life ON animals (life_expectancy);
CREATE INDEX idx_animals_name ON animals (name);
CREATE INDEX idx_animals_created ON animals (created_at);



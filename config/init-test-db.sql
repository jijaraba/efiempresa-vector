-- Enable pgvector extension
CREATE EXTENSION IF NOT EXISTS vector;

-- Create test database
CREATE DATABASE agentia_test;

-- Connect to test database and enable vector extension there too
\c agentia_test
CREATE EXTENSION IF NOT EXISTS vector;
# EfiEmpresa Vector - AI Document Search API

A Laravel-based API application that provides AI-powered document search capabilities using vector embeddings and PostgreSQL with pgvector extension.

## Features

- 🤖 **AI-Powered Search**: Vector-based semantic search using OpenAI embeddings
- 📄 **PDF Processing**: Upload and process PDF documents with automatic text extraction
- 🔐 **JWT Authentication**: Secure API access with JSON Web Tokens
- 🗄️ **Vector Database**: PostgreSQL with pgvector for efficient similarity search
- 📊 **RESTful API**: Clean and well-documented API endpoints
- 🧪 **Comprehensive Testing**: Full test suite with 100% passing tests

## Requirements

- Docker & Docker Compose
- OpenAI API Key (for embeddings)

## Installation & Setup

### 1. Clone the Repository
```bash
git clone <repository-url>
cd efiempresa_vector
```

### 2. Environment Configuration
Copy the `.env` file and configure your OpenAI API key:
```bash
# The .env file is already configured for Docker setup
# Update the OPENAI_API_KEY with your actual API key
OPENAI_API_KEY=your_openai_api_key_here
```

### 3. Start the Application
```bash
# Start all services (Laravel app, PostgreSQL, Memcached)
./vendor/bin/sail up -d

# Run database migrations and seeders
./vendor/bin/sail artisan migrate:fresh --seed
```

### 4. Install Dependencies (if needed)
```bash
./vendor/bin/sail composer install
```

The application will be available at: `http://localhost`

## Database Configuration

The application uses two PostgreSQL databases:
- **Production**: `agentia` (port 5439)
- **Testing**: `agentia_test` (port 5439)

Both databases include the pgvector extension for vector operations.

## Running Tests

Execute the complete test suite:
```bash
./vendor/bin/sail test
```

Run specific test suites:
```bash
# Authentication tests
./vendor/bin/sail test --filter=AuthTest

# Document management tests
./vendor/bin/sail test --filter=DocumentTest

# Search functionality tests
./vendor/bin/sail test --filter=QueryTest

# Basic API tests
./vendor/bin/sail test --filter=BasicTest
```

## API Documentation

### Base URL
```
http://localhost/api
```

### Authentication

#### Register User
- **POST** `/auth/register`
- **Body**:
```json
{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "password123",
  "password_confirmation": "password123"
}
```
- **Response**:
```json
{
  "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
  "token_type": "bearer",
  "expires_in": 3600,
  "user": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com"
  }
}
```

#### Login
- **POST** `/auth/login`
- **Body**:
```json
{
  "email": "john@example.com",
  "password": "password123"
}
```
- **Response**: Same as register

#### Logout
- **POST** `/auth/logout`
- **Headers**: `Authorization: Bearer {token}`
- **Response**:
```json
{
  "message": "Successfully logged out"
}
```

#### Refresh Token
- **POST** `/auth/refresh`
- **Headers**: `Authorization: Bearer {token}`
- **Response**: New token (same format as login)

#### Get Current User
- **GET** `/auth/me`
- **Headers**: `Authorization: Bearer {token}`
- **Response**:
```json
{
  "id": 1,
  "name": "John Doe",
  "email": "john@example.com",
  "email_verified_at": null,
  "created_at": "2025-01-06T00:00:00.000000Z",
  "updated_at": "2025-01-06T00:00:00.000000Z"
}
```

#### Get User Profile
- **GET** `/user`
- **Headers**: `Authorization: Bearer {token}`
- **Response**: Same as `/auth/me`

---

### Document Management

#### Upload PDF Document
- **POST** `/documents/upload`
- **Headers**: `Authorization: Bearer {token}`
- **Body** (multipart/form-data):
```
file: [PDF file]
```
- **Response**:
```json
{
  "message": "Document uploaded and processed successfully",
  "document": {
    "id": 1,
    "name": "document",
    "original_filename": "document.pdf",
    "file_path": "documents/1234567890_document.pdf",
    "user_id": 1,
    "language": "en",
    "total_pages": 5,
    "created_at": "2025-01-06T00:00:00.000000Z",
    "updated_at": "2025-01-06T00:00:00.000000Z",
    "pages": [
      {
        "id": 1,
        "document_id": 1,
        "page_number": 1,
        "content": "Extracted text content from page 1...",
        "embedding": [0.123, -0.456, 0.789, ...],
        "created_at": "2025-01-06T00:00:00.000000Z",
        "updated_at": "2025-01-06T00:00:00.000000Z"
      }
    ]
  }
}
```

#### List User Documents
- **GET** `/documents`
- **Headers**: `Authorization: Bearer {token}`
- **Response**:
```json
{
  "data": [
    {
      "id": 1,
      "name": "document.pdf",
      "file_path": "documents/uuid-filename.pdf",
      "total_pages": 5,
      "user_id": 1,
      "created_at": "2025-01-06T00:00:00.000000Z",
      "updated_at": "2025-01-06T00:00:00.000000Z"
    }
  ]
}
```

#### Get Specific Document
- **GET** `/documents/{id}`
- **Headers**: `Authorization: Bearer {token}`
- **Response**:
```json
{
  "id": 1,
  "name": "document.pdf",
  "file_path": "documents/uuid-filename.pdf",
  "total_pages": 5,
  "user_id": 1,
  "created_at": "2025-01-06T00:00:00.000000Z",
  "updated_at": "2025-01-06T00:00:00.000000Z",
  "pages": [
    {
      "id": 1,
      "page_number": 1,
      "content": "Page content...",
      "document_id": 1
    }
  ]
}
```

#### Delete Document
- **DELETE** `/documents/{id}`
- **Headers**: `Authorization: Bearer {token}`
- **Response**:
```json
{
  "message": "Document deleted successfully"
}
```

---

### AI Search

#### Perform Semantic Search
- **POST** `/query`
- **Headers**: `Authorization: Bearer {token}`
- **Body**:
```json
{
  "query": "What is artificial intelligence?"
}
```
- **Response**:
```json
{
  "query": "What is artificial intelligence?",
  "results": [
    {
      "page_number": 1,
      "content": "Artificial intelligence (AI) is...",
      "document_name": "ai-guide.pdf",
      "distance": 0.123
    }
  ],
  "total_results": 1,
  "execution_time": "0.45s"
}
```

#### Get Query History
- **GET** `/query/history`
- **Headers**: `Authorization: Bearer {token}`
- **Response**:
```json
{
  "data": [
    {
      "id": 1,
      "query": "What is artificial intelligence?",
      "results_count": 3,
      "user_id": 1,
      "created_at": "2025-01-06T00:00:00.000000Z"
    }
  ]
}
```

## Additional Features

### API Documentation (Swagger)
Access the interactive API documentation at:
```
http://localhost/api/documentation
```

### Error Responses
All endpoints return consistent error responses:
```json
{
  "message": "Error description",
  "errors": {
    "field": ["Validation error message"]
  }
}
```

### HTTP Status Codes
- `200` - Success
- `201` - Created
- `400` - Bad Request
- `401` - Unauthorized
- `403` - Forbidden
- `404` - Not Found
- `422` - Validation Error
- `500` - Server Error

## Architecture

### Technology Stack
- **Backend**: Laravel 12
- **Database**: PostgreSQL with pgvector extension
- **Authentication**: JWT (tymon/jwt-auth)
- **AI/ML**: OpenAI API for embeddings
- **PDF Processing**: Custom PDF service
- **Testing**: Pest PHP
- **Containerization**: Docker with Laravel Sail

### Key Components
- **EmbeddingService**: Generates vector embeddings using OpenAI
- **PdfService**: Extracts text content from PDF files
- **Vector Search**: PostgreSQL pgvector for similarity search
- **JWT Authentication**: Secure API access
- **Comprehensive Testing**: 22 tests with 100% pass rate

## Development

### Commands
```bash
# Clear application caches
./vendor/bin/sail artisan cache:clear
./vendor/bin/sail artisan config:clear
./vendor/bin/sail artisan route:clear

# Database operations
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan migrate:fresh --seed
./vendor/bin/sail artisan migrate:status

# Generate API documentation
./vendor/bin/sail artisan l5-swagger:generate
```

### Logs
Access application logs:
```bash
./vendor/bin/sail logs
```

## Troubleshooting

### Common Issues

1. **Database Connection Failed**
   ```bash
   # Ensure containers are running
   ./vendor/bin/sail ps
   
   # Restart if needed
   ./vendor/bin/sail restart
   ```

2. **OpenAI API Errors**
   - Verify your OpenAI API key in `.env`
   - Check API usage limits

3. **File Upload Issues**
   - Ensure storage permissions are correct
   - Check file size limits in PHP configuration

## License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
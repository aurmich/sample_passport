pipeline {
    agent any
    
    environment {
        APP_ENV = 'testing'
        APP_KEY = credentials('app-key')
    }
    
    stages {
        stage('Checkout') {
            steps {
                checkout scm
            }
        }
        
        stage('Build') {
            steps {
                sh 'composer install --no-interaction --prefer-dist'
                sh 'touch database/database.sqlite database/testing.sqlite'
                sh 'php artisan migrate'
                sh 'php artisan db:seed'
                sh 'php artisan passport:keys'
            }
        }
        
        stage('Tests') {
            parallel {
                stage('Unit & Feature Tests') {
                    steps {
                        sh 'composer test'
                    }
                }
                
                stage('Security Audit') {
                    steps {
                        sh 'composer audit'
                    }
                }
            }
        }
        
        stage('Code Quality') {
            parallel {
                stage('PHPStan') {
                    steps {
                        sh 'composer phpstan'
                    }
                }
                
                stage('Psalm') {
                    steps {
                        sh 'composer psalm'
                    }
                }
                
                stage('PHPMD') {
                    steps {
                        sh 'composer phpmd'
                    }
                }
                
                stage('Code Style') {
                    steps {
                        sh './vendor/bin/pint --test'
                    }
                }
            }
        }
        
        stage('Architecture') {
            steps {
                sh 'composer deptrac'
                sh 'composer phpcpd'
            }
        }
        
        stage('Reports') {
            steps {
                sh 'composer phpmetrics'
                publishHTML([
                    reportDir: 'build/metrics',
                    reportFiles: 'index.html',
                    reportName: 'PHPMetrics Report'
                ])
            }
        }
    }
    
    post {
        always {
            junit 'build/logs/junit.xml'
        }
        success {
            echo 'Pipeline succeeded!'
        }
        failure {
            echo 'Pipeline failed!'
        }
    }
}